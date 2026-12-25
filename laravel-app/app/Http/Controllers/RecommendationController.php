<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request, RecommendationService $service): JsonResponse
    {
        $recs = collect($service->getRecommendations($request->user()->id));
        $books = Book::findMany($recs->pluck('book_id')->filter())->keyBy('id');

        // Keep the recommender's order and skip books that no longer exist.
        $data = $recs
            ->filter(fn ($rec) => $books->has(data_get($rec, 'book_id')))
            ->map(fn ($rec) => [
                ...$books[$rec['book_id']]->only(['id', 'title', 'author', 'description', 'genres', 'cover_image']),
                'score' => $rec['score'] ?? null,
            ])
            ->values();

        return response()->json(['success' => true, 'data' => $data]);
    }
}
