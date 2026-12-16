<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Repositories\Contracts\FavoriteRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    private const MAX_FAVORITES = 3;

    public function __construct(private readonly FavoriteRepository $favorites) {}

    public function index()
    {
        return $this->respond();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'nickname' => 'nullable|string|max:255',
        ]);

        $current = $this->favorites->allFor(Auth::user());

        if ($current->where('city', $validated['city'])->where('country', $validated['country'])->isNotEmpty()) {
            return $this->respond('City already in favorites');
        }

        if ($current->count() >= self::MAX_FAVORITES) {
            return response()->json([
                'error' => 'Limit reached',
                'message' => 'You can only track 3 cities. Remove one to add another.',
            ], 422);
        }

        $this->favorites->add(Auth::user(), $validated);

        return $this->respond('Added to favorites', 201);
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'nickname' => 'nullable|string|max:255',
        ]);

        $this->favorites->rename($this->find($id), $validated['nickname'] ?? null);

        return $this->respond('Nickname updated successfully');
    }

    public function destroy(int $id)
    {
        $this->favorites->remove($this->find($id));

        return $this->respond('Removed from favorites');
    }

    /** Looks only among the signed-in user's own favorites. */
    private function find(int $id): Favorite
    {
        return $this->favorites->allFor(Auth::user())->firstWhere('id', $id) ?? abort(404, 'Favorite not found.');
    }

    private function respond(?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json(array_filter(['message' => $message]) + [
            'favorites' => $this->favorites->allFor(Auth::user()),
        ], $status);
    }
}
