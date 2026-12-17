<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElderlyHealthRecord extends Model
{
    protected $fillable = [
        'resident_id',
        'posyandu_service_id',
        'checkup_date',
        'blood_pressure',
        'weight_kg',
        'blood_sugar',
        'cholesterol',
        'uric_acid',
        'complaints',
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