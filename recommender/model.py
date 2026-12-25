"""Hybrid book recommender.

A predicted rating is a baseline (overall mean + how generous the user is + how
well liked the book is) plus a correction from the user's own ratings of similar
books. Two books are similar when the same people like them (collaborative) or
when they share genres, author and description words (content).

New users have no ratings to correct with, so they get the best-liked books.
"""

import json
import re

import numpy as np
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

# Shrinkage: how many ratings it takes before we trust a signal.
BOOK_BIAS_SHRINK = 5
USER_BIAS_SHRINK = 3
CO_RATING_SHRINK = 5
NEIGHBOUR_SHRINK = 0.5

MIN_RATING, MAX_RATING = 1, 5
DEFAULT_MEAN = 3.0


def _tokens(book) -> list[str]:
    genres = book.genres
    if isinstance(genres, str):
        genres = json.loads(genres)
    # Repeated tokens weigh more: genres matter most, then author, then words.
    return (
        [f"genre:{g}" for g in genres or []] * 3
        + [f"author:{book.author}"] * 2
        + re.findall(r"\w{3,}", (book.description or "").lower())
    )


class Recommender:
    def __init__(self, books: pd.DataFrame, ratings: pd.DataFrame):
        self.book_ids = books["id"].to_numpy()
        ratings = ratings[ratings["book_id"].isin(self.book_ids)]
        users = pd.Index(ratings["user_id"].unique())
        self.user_rows = {int(user): row for row, user in enumerate(users)}

        rows = users.get_indexer(ratings["user_id"])
        cols = pd.Index(self.book_ids).get_indexer(ratings["book_id"])
        values = np.zeros((len(users), len(books)))
        rated = np.zeros_like(values)
        values[rows, cols] = ratings["rating"].to_numpy(dtype=float)
        rated[rows, cols] = 1
        self.rated = rated.astype(bool)

        self.mean = float(ratings["rating"].mean()) if len(ratings) else DEFAULT_MEAN
        residual = (values - self.mean) * rated
        self.book_bias = residual.sum(axis=0) / (rated.sum(axis=0) + BOOK_BIAS_SHRINK)
        residual = (residual - self.book_bias) * rated
        self.user_bias = residual.sum(axis=1) / (rated.sum(axis=1) + USER_BIAS_SHRINK)
        self.residual = (residual - self.user_bias[:, None]) * rated

        self.similarity = self._content_similarity(books)
        if len(users):
            together = rated.T @ rated
            self.similarity += cosine_similarity(self.residual.T) * together / (together + CO_RATING_SHRINK)

    @staticmethod
    def _content_similarity(books: pd.DataFrame) -> np.ndarray:
        if books.empty:
            return np.zeros((0, 0))
        documents = [_tokens(book) for book in books.itertuples()]
        return cosine_similarity(TfidfVectorizer(analyzer=lambda doc: doc).fit_transform(documents))

    def recommend(self, user_id: int, top_n: int) -> list[dict]:
        """Best unrated books for the user, highest predicted rating first."""
        scores = self.mean + self.book_bias
        candidates = np.arange(len(self.book_ids))

        row = self.user_rows.get(user_id)
        if row is not None:
            seen = self.rated[row]
            weights = self.similarity[:, seen]
            correction = weights @ self.residual[row, seen] / (np.abs(weights).sum(axis=1) + NEIGHBOUR_SHRINK)
            scores = scores + self.user_bias[row] + correction
            candidates = candidates[~seen]

        best = candidates[np.argsort(-scores[candidates], kind="stable")][:top_n]
        return [
            {
                "book_id": int(self.book_ids[i]),
                "score": round(float(np.clip(scores[i], MIN_RATING, MAX_RATING)), 2),
            }
            for i in best
        ]
