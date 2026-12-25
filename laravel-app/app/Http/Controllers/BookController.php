<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Rating;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): JsonResponse
    {
        $search = trim($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');

        $books = Book::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['title', 'author'], 'like', "%{$search}%"))
            ->withCount('ratings')
            ->withAvg('ratings', 'rating')
            ->with(['ratings' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $books->map(fn (Book $book) => [
                ...$book->only(['id', 'title', 'author', 'description', 'genres', 'cover_image']),
                'my_rating' => $book->ratings->first()?->rating,
                ...$this->summary($book),
            ]),
            'total' => $books->total(),
            'per_page' => $books->perPage(),
        ]);
    }

    public function rate(Request $request, Book $book, RecommendationService $recommendations): JsonResponse
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);

        Rating::updateOrCreate(
            ['user_id' => $request->user()->id, 'book_id' => $book->id],
            ['rating' => $data['rating']],
        );

        return $this->ratingChanged($request, $book, $recommendations);
    }

    public function unrate(Request $request, Book $book, RecommendationService $recommendations): JsonResponse
    {
        $book->ratings()->where('user_id', $request->user()->id)->delete();

        return $this->ratingChanged($request, $book, $recommendations);
    }

    private function ratingChanged(Request $request, Book $book, RecommendationService $recommendations): JsonResponse
    {
        $recommendations->forget($request->user()->id);

        return response()->json([
            'my_rating' => $book->ratings()->where('user_id', $request->user()->id)->value('rating'),
            ...$this->summary($book->loadCount('ratings')->loadAvg('ratings', 'rating')),
        ]);
    }

    private function summary(Book $book): array
    {
        return [
            'ratings_count' => $book->ratings_count,
            'average_rating' => $book->ratings_count ? round((float) $book->ratings_avg_rating, 1) : null,
        ];
    }
}
