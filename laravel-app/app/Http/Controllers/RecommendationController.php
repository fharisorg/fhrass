<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request, RecommendationService $service): JsonResponse
    {
        $recs = $service->getRecommendations($request->user()->id);

        return response()->json(['success' => true, 'data' => $recs]);
    }
}
