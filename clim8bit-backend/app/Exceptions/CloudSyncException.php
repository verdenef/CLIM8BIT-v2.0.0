<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;

/** Thrown when Firestore rejects a write, so a change is never reported as saved when it was not. */
class CloudSyncException extends \RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'We could not save your changes right now. Please try again.',
        ], 503);
    }
}
