<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content',
        'image_url',
        'authenticity_score',
        'is_filtered'
    ];

    protected $casts = [
        'authenticity_score' => 'float',
        'is_filtered' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function interactions()
    {
        return $this->hasMany(Interaction::class);
    }

    public function embedding()
    {
        return $this->hasOne(PostEmbedding::class);
    }

    /**
     * Helper to get reaction count
     */
    public function getReactionCountAttribute()
    {
        return $this->interactions()->where('type', 'reaction')->count();
    }
}
