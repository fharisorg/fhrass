# Book recommender

Small FastAPI service that Laravel calls for book recommendations. It reads the
`books` and `ratings` tables and refits itself when they change.

```bash
cd recommender
python3 -m venv .venv && . .venv/bin/activate
pip install -r requirements.txt
uvicorn main:app --port 8001
```

By default it reads `laravel-app/database/database.sqlite`. For another database,
set `DATABASE_URL` to a SQLAlchemy URL (and install its driver), for example
`mysql+pymysql://user:pass@host/db`.

It has no authentication, so keep it on localhost or a private network. If it does
not run on `http://127.0.0.1:8001`, set `RECOMMENDER_URL` in Laravel's `.env`.

- `POST /recommend` with `{"user_id": 1, "top_n": 10}` returns
  `{"recommendations": [{"book_id": 2, "score": 4.8}]}`, best first. `score` is the
  predicted 1-5 rating. Books the user has already rated are left out.
- `GET /health` returns 503 when the database can't be read.

Laravel caches each user's results for an hour, or until that user rates a book (`php artisan cache:clear` resets it).

Tests: `pip install -r requirements-dev.txt && pytest`
