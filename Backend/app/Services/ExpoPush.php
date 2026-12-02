<?php

namespace App\Services;

use App\Models\PushToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends phone notifications through Expo's push service (it delivers to Android via Firebase
 * and to iOS via Apple). No API key is needed for Expo; Android delivery needs the app built
 * with Firebase credentials (see the mobile setup notes).
 */
class ExpoPush
{
    private const ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    /** Whether phone notifications are sent at all (PUSH_NOTIFICATIONS=false in .env turns them off). */
    public static function enabled(): bool
    {
        return filter_var(env('PUSH_NOTIFICATIONS', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function isExpoToken(string $token): bool
    {
        return (bool) preg_match('/^(ExponentPushToken|ExpoPushToken)\[.+\]$/', $token);
    }

    /**
     * Send one notification to every phone the user is logged in on.
     *
     * @param array<string, mixed> $data Extra data the app receives when the notification is tapped
     * @return int Number of phones it was sent to
     */
    public static function sendToUser(int $userId, string $title, string $body, array $data = []): int
    {
        if (!static::enabled()) {
            return 0;
        }

        $tokens = PushToken::where('user_id', $userId)->pluck('token')->all();
        if ($tokens === []) {
            return 0;
        }

        $messages = array_map(fn (string $token) => [
            'to' => $token,
            'title' => $title,
            'body' => $body,
            'data' => $data,
            'sound' => 'default',
            'priority' => 'high',
            'channelId' => 'default',
        ], $tokens);

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->post(self::ENDPOINT, $messages);

            if (!$response->successful()) {
                Log::warning('Expo push request failed', ['status' => $response->status(), 'body' => $response->body()]);
                return 0;
            }

            // Remove tokens of phones that uninstalled the app or turned notifications off
            foreach ((array) $response->json('data', []) as $i => $ticket) {
                if (($ticket['status'] ?? null) === 'error'
                    && ($ticket['details']['error'] ?? null) === 'DeviceNotRegistered'
                    && isset($tokens[$i])) {
                    PushToken::where('token', $tokens[$i])->delete();
                    Log::info('Removed push token of an unregistered device', ['user_id' => $userId]);
                }
            }

            PushToken::whereIn('token', $tokens)->update(['last_used_at' => now()]);

            return count($tokens);
        } catch (\Throwable $e) {
            Log::warning('Expo push send error: ' . $e->getMessage());
            return 0;
        }
    }
}
