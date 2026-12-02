<?php

namespace App\Http\Controllers;

use App\Models\PushToken;
use App\Services\ExpoPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** The mobile app saves its Expo push token here so notifications reach the phone. */
class PushTokenController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|max:255',
            'platform' => 'nullable|string|in:android,ios,web',
        ]);

        if (!ExpoPush::isExpoToken($data['token'])) {
            return response()->json(['success' => false, 'message' => 'Invalid push token.'], 422);
        }

        $user = $request->user();

        // One phone belongs to whoever is logged in on it now
        PushToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $user->user_id, 'platform' => $data['platform'] ?? null, 'last_used_at' => now()]
        );

        Log::info('Push token saved', ['user_id' => $user->user_id, 'platform' => $data['platform'] ?? null]);

        return response()->json(['success' => true, 'message' => 'Phone notifications are on.']);
    }

    /** Called on logout so the phone stops getting this user's notifications. */
    public function destroy(Request $request)
    {
        $data = $request->validate(['token' => 'required|string|max:255']);

        PushToken::where('token', $data['token'])
            ->where('user_id', $request->user()->user_id)
            ->delete();

        return response()->json(['success' => true]);
    }
}
