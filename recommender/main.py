"""HTTP API for the book recommender. Reads books and ratings from Laravel's database."""

import logging
import os
from pathlib import Path
from threading import Lock

import pandas as pd
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field
from sqlalchemy import create_engine, text
from sqlalchemy.exc import SQLAlchemyError

from model import Recommender

LARAVEL_SQLITE = Path(__file__).resolve().parent.parent / "laravel-app/database/database.sqlite"
# Read-only, so a wrong path is an error instead of a new empty database.
DATABASE_URL = os.environ.get("DATABASE_URL") or f"sqlite:///file:{LARAVEL_SQLITE}?mode=ro&uri=true"

logger = logging.getLogger("uvicorn.error")


class ModelStore:
    """Keeps the fitted model and refits it when books or ratings change."""

    # SUM(rating) catches an edit made in the same second as the previous one.
    VERSION_SQL = (
        "SELECT COUNT(*), MAX(id), MAX(updated_at), 0 FROM books "
        "UNION ALL SELECT COUNT(*), MAX(id), MAX(updated_at), SUM(rating) FROM ratings"
    )

    def __init__(self, url: str):
        self.engine = create_engine(url)
        self.lock = Lock()
        self.version = None
        self.model = None

    def get(self) -> Recommender:
        with self.lock, self.engine.connect() as db:
            version = [tuple(row) for row in db.execute(text(self.VERSION_SQL))]
            if version != self.version:
                books = pd.read_sql(text("SELECT id, author, description, genres FROM books ORDER BY id"), db)
                ratings = pd.read_sql(text("SELECT user_id, book_id, rating FROM ratings"), db)
                self.model = Recommender(books, ratings)
                self.version = version
                logger.info("Model fitted on %d books and %d ratings", len(books), len(ratings))
            return self.model


class RecommendRequest(BaseModel):
    user_id: int
    top_n: int = Field(default=10, ge=1, le=100)


app = FastAPI(title="Book recommender")
store = ModelStore(DATABASE_URL)


def current_model() -> Recommender:
    try:
        return store.get()
    except SQLAlchemyError as error:
        logger.error("Cannot read the database: %s", error)
        raise HTTPException(503, "The book database is unavailable") from error


@app.get("/health")
def health() -> dict:
    current_model()
    return {"status": "ok"}


@app.post("/recommend")
def recommend(request: RecommendRequest) -> dict:
    return {"recommendations": current_model().recommend(request.user_id, request.top_n)}
