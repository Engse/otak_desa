<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\DataQualityService;

/** Pemeriksaan Kualitas Data: temuan nyata yang dihitung dari database (bukan angka tetap). */
class DataQualityController extends Controller
{
    public function index(DataQualityService $quality)
    {
        return view('staff.database.kualitas', [
            'stats' => $quality->summary(),
            'incomplete' => $quality->incompleteResidents(),
            'duplicates' => $quality->duplicateGroups(),
            'mismatches' => $quality->regionMismatches(),
            'noHead' => $quality->familiesWithoutHead(),
            'emptyFamilies' => $quality->familiesWithoutMembers(),
        ]);
    }
}
