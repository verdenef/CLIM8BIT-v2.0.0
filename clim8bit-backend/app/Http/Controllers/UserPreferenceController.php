<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserPreferenceController extends Controller
{
    public function __construct(private readonly UserRepository $users) {}

    public function update(Request $request)
    {
        $validated = $request->validate([
            'temperature_unit' => 'required|in:C,F',
        ]);

        return response()->json([
            'message' => 'Preferences updated',
            'user' => $this->users->update(Auth::user(), $validated),
        ]);
    }
}
