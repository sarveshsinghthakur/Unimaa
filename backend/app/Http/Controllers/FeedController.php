<?php

namespace App\Http\Controllers;

use App\Services\FeedRankingService;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    protected $rankingService;

    public function __construct(FeedRankingService $rankingService)
    {
        $this->rankingService = $rankingService;
    }

    /**
     * Get personalized feed
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        // The service handles fetching posts and ranking them
        $feed = $this->rankingService->getPersonalizedFeed($user, 20);
        
        return response()->json($feed);
    }
}
