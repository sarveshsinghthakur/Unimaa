<?php

namespace App\Services;

use App\Models\User;
use App\Models\Post;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FeedRankingService
{
    protected $embeddingService;

    // Weights defined in the project brief
    const WEIGHT_AUTHENTICITY = 0.25;
    const WEIGHT_RELATIONSHIP = 0.35;
    const WEIGHT_SIMILARITY = 0.25;
    const WEIGHT_TIME_DECAY = 0.15;

    public function __construct(MockEmbeddingService $embeddingService)
    {
        $this->embeddingService = $embeddingService;
    }

    /**
     * Get a personalized, ranked feed for the user
     */
    public function getPersonalizedFeed(User $user, int $perPage = 20)
    {
        // 1. Get user's interest vector
        $userInterestVector = $this->calculateUserInterestVector($user);
        
        // 2. Get relationship depth scores for all authors the user interacts with
        $relationshipScores = $this->calculateRelationshipScores($user);
        
        // 3. Fetch candidate posts (exclude own posts)
        $posts = Post::with(['user', 'embedding'])
            ->where('user_id', '!=', $user->id)
            ->get();

        // 4. Score each post
        $scoredPosts = $posts->map(function ($post) use ($userInterestVector, $relationshipScores) {
            $authScore = $post->authenticity_score;
            
            $relScore = $relationshipScores[$post->user_id] ?? 0.0;
            
            $simScore = 0.5; // Default neutral for cold start
            if ($userInterestVector && $post->embedding) {
                $postVector = json_decode($post->embedding->embedding, true);
                // Cosine similarity returns [-1, 1], normalize to [0, 1]
                $rawSim = $this->embeddingService->cosineSimilarity($userInterestVector, $postVector);
                $simScore = ($rawSim + 1) / 2;
            }
            
            $hoursOld = Carbon::parse($post->created_at)->diffInHours(now());
            // Time decay: 1 / (1 + hours * 0.1)
            $timeScore = 1 / (1 + ($hoursOld * 0.1));
            
            $finalScore = (self::WEIGHT_AUTHENTICITY * $authScore)
                        + (self::WEIGHT_RELATIONSHIP * $relScore)
                        + (self::WEIGHT_SIMILARITY * $simScore)
                        + (self::WEIGHT_TIME_DECAY * $timeScore);
                        
            $post->ranking_score = $finalScore;
            return $post;
        });

        // 5. Sort by score descending and manually paginate
        $sortedPosts = $scoredPosts->sortByDesc('ranking_score')->values();
        
        // Using Laravel's paginator manually for collection
        $page = request()->get('page', 1);
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $sortedPosts->forPage($page, $perPage),
            $sortedPosts->count(),
            $perPage,
            $page,
            ['path' => request()->url()]
        );
        
        return $paginated;
    }

    /**
     * Average the embeddings of posts the user has interacted with
     */
    private function calculateUserInterestVector(User $user): ?array
    {
        $interactedPosts = DB::table('interactions')
            ->join('post_embeddings', 'interactions.post_id', '=', 'post_embeddings.post_id')
            ->where('interactions.user_id', $user->id)
            ->select('post_embeddings.embedding')
            ->limit(50) // look at last 50 interactions
            ->get();
            
        if ($interactedPosts->isEmpty()) {
            return null;
        }

        $vectorSum = array_fill(0, 128, 0.0);
        $count = 0;

        foreach ($interactedPosts as $row) {
            $vector = json_decode($row->embedding, true);
            if (is_array($vector) && count($vector) === 128) {
                for ($i = 0; $i < 128; $i++) {
                    $vectorSum[$i] += $vector[$i];
                }
                $count++;
            }
        }

        if ($count === 0) return null;

        // Average the vectors
        for ($i = 0; $i < 128; $i++) {
            $vectorSum[$i] /= $count;
        }

        return $vectorSum;
    }

    /**
     * Returns an array of [author_id => normalized_score]
     */
    private function calculateRelationshipScores(User $user): array
    {
        // Get raw counts of interactions with each author
        $interactionCounts = DB::table('interactions')
            ->join('posts', 'interactions.post_id', '=', 'posts.id')
            ->where('interactions.user_id', $user->id)
            ->select('posts.user_id as author_id', DB::raw('count(*) as total'))
            ->groupBy('posts.user_id')
            ->get();
            
        if ($interactionCounts->isEmpty()) {
            return [];
        }

        // Find the max interaction count for normalization
        $maxInteractions = $interactionCounts->max('total');
        
        $scores = [];
        foreach ($interactionCounts as $row) {
            // Normalize to [0, 1]
            $scores[$row->author_id] = $row->total / $maxInteractions;
        }
        
        return $scores;
    }
    
    /**
     * Simple heuristic to determine post authenticity score [0, 1]
     */
    public function calculateAuthenticityScore(string $content, ?string $imageUrl): float
    {
        $score = 0.5; // Base score
        
        // Text-only posts tend to be more genuine thoughts rather than performative photos
        if (empty($imageUrl)) {
            $score += 0.15;
        }
        
        // Longer, thoughtful text gets a bump
        if (strlen($content) > 50) {
            $score += 0.1;
        }
        
        // Use of first-person pronouns indicates personal voice
        if (preg_match('/\b(I|me|my|mine|we|our)\b/i', $content)) {
            $score += 0.1;
        }
        
        // ALL CAPS is usually shouting or performative
        if (preg_match('/^[A-Z0-9\s\W]+$/', $content) && strlen($content) > 10) {
            $score -= 0.2;
        }
        
        // Mentioning filters (people usually say "no filter")
        if (stripos($content, 'filter') !== false) {
            $score += 0.15;
        }
        
        // Clamp to [0, 1]
        return min(1.0, max(0.0, $score));
    }
}
