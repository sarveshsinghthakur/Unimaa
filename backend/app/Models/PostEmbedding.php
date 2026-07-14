<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostEmbedding extends Model
{
    protected $fillable = [
        'post_id',
        'embedding'
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
