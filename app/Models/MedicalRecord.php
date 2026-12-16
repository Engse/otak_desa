<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $fillable = [
        'resident_id',
        'visit_date',
        'chief_complaint',
        'vital_signs',
        'diagnosis',
        'treatment',
        'prescription',
        'examiner_name',
        'notes',
    ];

    public function resident()
    {
        return $this->belongsTo(Resident::class);
    }
}