<?php

namespace App\Http\Controllers;

use App\Models\Interaction;
use Illuminate\Http\Request;

class InteractionController extends Controller
{
    /**
     * Log a user interaction against a post
     */
    public function store(Request $request)
    {
        $request->validate([
            'post_id' => 'required|exists:posts,id',
            'type' => 'required|in:view,reply,reaction'
        ]);

        $user = $request->user();

        // Optional: prevent multiple 'reaction' types per user per post
        if ($request->type === 'reaction') {
            $existing = Interaction::where('user_id', $user->id)
                ->where('post_id', $request->post_id)
                ->where('type', 'reaction')
                ->first();
                
            if ($existing) {
                return response()->json([
                    'message' => 'Already reacted to this post'
                ], 422);
            }
        }

        $interaction = Interaction::create([
            'user_id' => $user->id,
            'post_id' => $request->post_id,
            'type' => $request->type
        ]);

        return response()->json([
            'message' => 'Interaction logged',
            'data' => $interaction
        ], 201);
    }
}
