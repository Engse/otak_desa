<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosyanduService extends Model
{
    protected $fillable = [
        'title',
        'service_date',
        'location',
        'service_type',
        'notes',
    ];

    public function childGrowthRecords()
    {
        return $this->hasMany(ChildGrowthRecord::class);
    }

    public function elderlyHealthRecords()
    {
        return $this->hasMany(ElderlyHealthRecord::class);
    }
}