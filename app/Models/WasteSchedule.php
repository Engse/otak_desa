<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WasteSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'area_name',
        'day_of_week',
        'time_slot',
        'waste_type',
        'officer_name',
        'vehicle_info',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}