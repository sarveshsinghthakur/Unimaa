<?php

namespace App\Services;

use App\Models\Post;

class MockEmbeddingService
{
    /**
     * Generate a 128-dimensional mock embedding for a text string.
     * Uses a deterministic approach so similar words yield similar vectors.
     */
    public function generateEmbedding(string $text): array
    {
        $vector = array_fill(0, 128, 0.0);
        $words = str_word_count(strtolower($text), 1);
        
        foreach ($words as $word) {
            // Basic CRC32 hash to map the word to a bucket
            $hash = crc32($word);
            $index = $hash % 128;
            
            // Increment the bucket to simulate term frequency
            $vector[$index] += 1.0;
        }
        
        return $this->normalizeVector($vector);
    }

    /**
     * Calculate cosine similarity between two vectors.
     */
    public function cosineSimilarity(array $v1, array $v2): float
    {
        if (count($v1) !== count($v2)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normV1 = 0.0;
        $normV2 = 0.0;

        for ($i = 0; $i < count($v1); $i++) {
            $dotProduct += $v1[$i] * $v2[$i];
            $normV1 += pow($v1[$i], 2);
            $normV2 += pow($v2[$i], 2);
        }

        $normV1 = sqrt($normV1);
        $normV2 = sqrt($normV2);

        if ($normV1 == 0 || $normV2 == 0) {
            return 0.0;
        }

        return $dotProduct / ($normV1 * $normV2);
    }

    /**
     * L2 Normalize a vector
     */
    private function normalizeVector(array $vector): array
    {
        $norm = 0.0;
        foreach ($vector as $val) {
            $norm += pow($val, 2);
        }
        
        $norm = sqrt($norm);
        
        if ($norm == 0) return $vector;

        foreach ($vector as &$val) {
            $val = $val / $norm;
        }

        return $vector;
    }
}
