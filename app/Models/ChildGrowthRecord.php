<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChildGrowthRecord extends Model
{
    protected $fillable = [
        'resident_id',
        'posyandu_service_id',
        'checkup_date',
        'age_months',
        'weight_kg',
        'height_cm',
        'head_circumference_cm',
        'upper_arm_circumference_cm',
        'nutrition_status',
        'immunization_given',
        'notes',
    ];

    public function resident()
    {
        return $this->belongsTo(Resident::class);
    }

    public function posyanduService()
    {
        return $this->belongsTo(PosyanduService::class);
    }
}