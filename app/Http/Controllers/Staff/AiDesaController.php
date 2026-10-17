<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use Illuminate\Support\Facades\Auth;

class AiDesaController extends Controller
{
    public function index()
    {
        return view('staff.ai-desa.index', [
            'recentConversations' => AiConversation::with('user')->latest('last_activity_at')->limit(15)->get(),
        ]);
    }
}
