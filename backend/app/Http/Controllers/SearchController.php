<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\MockEmbeddingService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    protected $embeddingService;

    public function __construct(MockEmbeddingService $embeddingService)
    {
        $this->embeddingService = $embeddingService;
    }

    /**
     * Search posts using natural language / semantic similarity
     */
    public function search(Request $request)
    {
        $query = $request->input('q');
        
        if (empty($query)) {
            return response()->json([
                'data' => [],
                'query' => ''
            ]);
        }

        // Generate vector for search query
        $queryVector = $this->embeddingService->generateEmbedding($query);
        
        // In production with pgvector, this would be: 
        // Post::orderByRaw("embedding <=> ?", [json_encode($queryVector)])->limit(10)->get()
        
        // Since we're using a mock in MySQL, we have to calculate it in PHP
        $posts = Post::with(['user', 'embedding'])->get();
        
        $scoredPosts = $posts->map(function ($post) use ($queryVector) {
            if (!$post->embedding) {
                $post->similarity_score = 0.0;
                return $post;
            }
            
            $postVector = json_decode($post->embedding->embedding, true);
            $post->similarity_score = $this->embeddingService->cosineSimilarity($queryVector, $postVector);
            return $post;
        });
        
        // Get top 10 most similar posts
        $results = $scoredPosts
            ->sortByDesc('similarity_score')
            ->take(10)
            ->values()
            // Make sure we strip out internal relationships if we want
            ->map(function ($post) {
                // Strip embedding from response to save bandwidth
                unset($post->embedding);
                return $post;
            });

        return response()->json([
            'data' => $results,
            'query' => $query
        ]);
    }
}
