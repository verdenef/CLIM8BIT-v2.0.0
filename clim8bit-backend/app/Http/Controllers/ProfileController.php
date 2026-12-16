<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private readonly UserRepository $users) {}

    public function updateEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        $user = Auth::user();
        $this->confirmPassword($request->password, 'password', 'The provided password is incorrect.');

        $owner = $this->users->findByEmail($request->email);
        if ($owner && $owner->id !== $user->id) {
            throw ValidationException::withMessages([
                'email' => ['The email has already been taken.'],
            ]);
        }

        return response()->json([
            'message' => 'Email updated successfully',
            'user' => $this->users->update($user, ['email' => $request->email]),
        ]);
    }

    public function updateUsername(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'username' => 'required|string|min:3|max:255|unique:users,name,'.$user->id.',id',
        ]);

        return response()->json([
            'message' => 'Username updated successfully',
            'user' => $this->users->update($user, ['name' => $request->username]),
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $this->confirmPassword($request->current_password, 'current_password', 'The current password is incorrect.');
        $this->users->update(Auth::user(), ['password' => $request->password]);

        return response()->json([
            'message' => 'Password changed successfully',
        ]);
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $this->confirmPassword($request->password, 'password', 'The provided password is incorrect.');

        $this->users->delete(Auth::user());

        // The account is gone, so only the session is left to clear.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Account deleted successfully',
        ]);
    }

    private function confirmPassword(string $password, string $field, string $message): void
    {
        if (! Hash::check($password, Auth::user()->password)) {
            throw ValidationException::withMessages([$field => [$message]]);
        }
    }
}
