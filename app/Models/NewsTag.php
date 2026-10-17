<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class NewsTag extends Model
{
    protected $fillable = ['name', 'slug'];

    public function news(): BelongsToMany
    {
        return $this->belongsToMany(News::class, 'news_news_tag', 'news_tag_id', 'news_id');
    }
}
