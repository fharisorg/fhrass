<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommendationService
{
    /**
     * Returns a list of ['book_id' => int, 'score' => float] items, best first.
     *
     * Returns an empty list when the recommender is unavailable. Failures are
     * not cached, so results come back as soon as the service does.
     */
    public function getRecommendations(int $userId, int $limit = 10): array
    {
        $key = $this->cacheKey($userId, $limit);
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached;
        }

        try {
            $response = Http::timeout(5)->post(config('services.recommender.url').'/recommend', [
                'user_id' => $userId,
                'top_n' => $limit,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Recommendation service unreachable', ['error' => $e->getMessage()]);

            return [];
        }

        $recommendations = $response->json('recommendations');

        if (! $response->successful() || ! is_array($recommendations)) {
            Log::warning('Recommendation service returned an invalid response', ['status' => $response->status()]);

            return [];
        }

        Cache::put($key, $recommendations, 3600);

        return $recommendations;
    }

    /**
     * Drops the cached list, so the user's next request reflects a new rating.
     */
    public function forget(int $userId, int $limit = 10): void
    {
        Cache::forget($this->cacheKey($userId, $limit));
    }

    private function cacheKey(int $userId, int $limit): string
    {
        return "recs_{$userId}_{$limit}";
    }
}
