<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'year',
        'period',
        'description',
        'cover_image',
        'category',
        'order_number',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
