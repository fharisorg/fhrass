import json
import sys
from pathlib import Path

import pytest
from fastapi.testclient import TestClient
from sqlalchemy import create_engine, text

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
import main  # noqa: E402

SCIFI, HISTORY = [1, 2, 3, 4], [5, 6, 7, 8]


@pytest.fixture
def db(tmp_path, monkeypatch):
    url = f"sqlite:///{tmp_path}/test.sqlite"
    engine = create_engine(url)
    with engine.begin() as c:
        c.execute(text("CREATE TABLE books (id INTEGER PRIMARY KEY, author, description, genres, updated_at)"))
        c.execute(text("CREATE TABLE ratings (id INTEGER PRIMARY KEY, user_id, book_id, rating, updated_at)"))
    monkeypatch.setattr(main, "store", main.ModelStore(url))
    return engine


@pytest.fixture
def client():
    return TestClient(main.app)


def add_books(db):
    with db.begin() as c:
        for i in SCIFI + HISTORY:
            genre = "خيال علمي" if i in SCIFI else "تاريخ"
            c.execute(text("INSERT INTO books VALUES (:i, :a, '', :g, 'x')"), {"i": i, "a": f"a{i}", "g": json.dumps([genre])})


def rate(db, user, ratings):
    with db.begin() as c:
        for book, rating in ratings.items():
            c.execute(text("INSERT INTO ratings (user_id, book_id, rating, updated_at) VALUES (:u, :b, :r, 'x')"), {"u": user, "b": book, "r": rating})


def ids(client, user, top_n=10):
    response = client.post("/recommend", json={"user_id": user, "top_n": top_n})
    assert response.status_code == 200
    items = response.json()["recommendations"]
    scores = [item["score"] for item in items]
    assert scores == sorted(scores, reverse=True) and all(1 <= s <= 5 for s in scores)
    return [item["book_id"] for item in items]


def test_content_drives_results_without_other_readers(db, client):
    add_books(db)
    rate(db, 1, {1: 5, 2: 5, 5: 1, 6: 1})
    assert ids(client, 1) == [3, 4, 7, 8]  # rated books are left out
    assert ids(client, 1, top_n=2) == [3, 4]


def test_similar_readers_influence_results(db, client):
    add_books(db)
    # Fans of book 1 also love history book 8 and dislike 7, which content alone can't tell apart.
    for user in range(10, 20):
        rate(db, user, {1: 5, 8: 5, 7: 1, 2: 1})
    for user in range(20, 30):
        rate(db, user, {1: 1, 8: 1, 7: 5, 2: 5})
    rate(db, 1, {1: 5, 2: 1})
    rate(db, 2, {1: 1, 2: 5})
    first, second = ids(client, 1), ids(client, 2)
    assert first.index(8) < first.index(7)
    assert second.index(7) < second.index(8)


def test_new_user_gets_best_liked_books(db, client):
    add_books(db)
    for user in range(1, 6):
        rate(db, user, {6: 5, 1: 2})
    result = ids(client, 999)
    assert result[0] == 6 and result[-1] == 1 and len(result) == 8


def test_new_ratings_are_picked_up(db, client):
    add_books(db)
    assert len(ids(client, 1)) == 8
    rate(db, 1, {5: 5})
    assert 5 not in ids(client, 1)


def test_edit_within_the_same_second_is_picked_up(db, client):
    add_books(db)
    rate(db, 1, {1: 5, 5: 1})
    assert ids(client, 1)[0] in SCIFI
    with db.begin() as c:
        c.execute(text("UPDATE ratings SET rating = CASE book_id WHEN 1 THEN 1 ELSE 4 END"))
    assert ids(client, 1)[0] in HISTORY


def test_empty_tables(db, client):
    assert ids(client, 1) == []


def test_user_who_rated_everything_gets_nothing(db, client):
    add_books(db)
    rate(db, 1, {i: 3 for i in SCIFI + HISTORY})
    assert ids(client, 1) == []


def test_invalid_request(db, client):
    assert client.post("/recommend", json={"user_id": 1, "top_n": 0}).status_code == 422


def test_missing_database_is_503(client, monkeypatch, tmp_path):
    monkeypatch.setattr(main, "store", main.ModelStore(f"sqlite:///file:{tmp_path}/none.sqlite?mode=ro&uri=true"))
    assert client.get("/health").status_code == 503
    assert client.post("/recommend", json={"user_id": 1}).status_code == 503
    assert not list(tmp_path.iterdir())
