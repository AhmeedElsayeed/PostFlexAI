<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Services\BestTimeToPostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PredictiveAnalyticsController extends Controller
{
    /**
     * @var BestTimeToPostService
     */
    protected $bestTimeToPostService;

    /**
     * PredictiveAnalyticsController constructor.
     *
     * @param BestTimeToPostService $bestTimeToPostService
     */
    public function __construct(BestTimeToPostService $bestTimeToPostService)
    {
        $this->bestTimeToPostService = $bestTimeToPostService;
    }

    /**
     * Get the best time to post for a given social account.
     *
     * @param Request $request
     * @param SocialAccount $socialAccount
     * @return JsonResponse
     */
    public function getBestTimeToPost(Request $request, SocialAccount $socialAccount): JsonResponse
    {
        // Add a policy check to ensure the user can access this social account
        $this->authorize('view', $socialAccount);

        $limit = $request->input('limit', 5);
        $bestTimes = $this->bestTimeToPostService->calculateBestTimes($socialAccount, (int)$limit);

        if ($bestTimes->isEmpty()) {
            return response()->json([
                'message' => 'Not enough data to calculate the best time to post. Please try again after more posts have been published and analyzed.',
                'data' => [],
            ], 404);
        }

        return response()->json(['data' => $bestTimes]);
    }
}
