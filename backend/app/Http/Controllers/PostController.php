<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostEmbedding;
use App\Services\MockEmbeddingService;
use App\Services\FeedRankingService;
use Illuminate\Http\Request;

class PostController extends Controller
{
    protected $embeddingService;
    protected $rankingService;

    public function __construct(MockEmbeddingService $embeddingService, FeedRankingService $rankingService)
    {
        $this->embeddingService = $embeddingService;
        $this->rankingService = $rankingService;
    }

    /**
     * Create a new post
     */
    public function store(Request $request)
    {
        $request->validate([
            'content' => 'required|string|max:1000',
            'image_url' => 'nullable|url|max:500'
        ]);

        $user = $request->user();
        
        // Compute authenticity score at creation time
        $authScore = $this->rankingService->calculateAuthenticityScore(
            $request->content, 
            $request->image_url
        );

        $post = Post::create([
            'user_id' => $user->id,
            'content' => $request->content,
            'image_url' => $request->image_url,
            'authenticity_score' => $authScore,
            'is_filtered' => false, // Hardcoded for this assessment unless a CV model is used
        ]);

        // Generate and save embedding synchronously (in production this would be queued)
        $vector = $this->embeddingService->generateEmbedding($post->content);
        
        PostEmbedding::create([
            'post_id' => $post->id,
            'embedding' => json_encode($vector),
        ]);

        // Eager load relationships for the response
        $post->load('user');

        return response()->json([
            'message' => 'Post created successfully',
            'data' => $post
        ], 201);
    }
}
