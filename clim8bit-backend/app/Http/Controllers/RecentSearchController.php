<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\RecentSearchRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecentSearchController extends Controller
{
    public function __construct(private readonly RecentSearchRepository $searches) {}

    public function index()
    {
        return response()->json([
            'recent_searches' => $this->searches->allFor(Auth::user()),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:2',
        ]);

        return response()->json([
            'message' => 'Recent search saved',
            'recent_search' => $this->searches->record(Auth::user(), $validated['city'], $validated['country']),
        ]);
    }

    public function clear()
    {
        $this->searches->clear(Auth::user());

        return response()->json([
            'message' => 'Recent searches cleared',
        ]);
    }
}
