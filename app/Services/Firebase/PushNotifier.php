<?php

namespace App\Services\Firebase;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends push notifications with Firebase Cloud Messaging (HTTP v1 API).
 *
 * A failed push must never break the main action (an order, for example),
 * so every error is caught and logged here.
 */
class PushNotifier
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function __construct(private GoogleAuth $auth)
    {
    }

    public function isEnabled(): bool
    {
        return (bool) config('firebase.push_enabled')
            && $this->auth->hasCredentials()
            && (bool) $this->auth->projectId();
    }

    /**
     * @param  array<int,int>  $userIds
     * @param  array<string,mixed>  $data  Extra data for the app (values are sent as text).
     */
    public function sendToUsers(array $userIds, string $title, string $body, array $data = []): void
    {
        $userIds = array_values(array_unique(array_filter($userIds)));

        if ($userIds === [] || !$this->isEnabled()) {
            return;
        }

        $data = array_map(fn ($value) => (string) $value, $data);

        foreach (DeviceToken::whereIn('user_id', $userIds)->get() as $device) {
            $this->sendToDevice($device, $title, $body, $data);
        }
    }

    private function sendToDevice(DeviceToken $device, string $title, string $body, array $data): void
    {
        try {
            $projectId = $this->auth->projectId();

            $response = Http::withToken($this->auth->accessToken(self::SCOPE))
                ->timeout(8)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $device->token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data' => (object) $data,
                        'android' => ['priority' => 'HIGH'],
                    ],
                ]);

            if ($response->successful()) {
                return;
            }

            // The app was uninstalled or the token expired: forget it.
            if ($response->status() === 404 || str_contains($response->body(), 'UNREGISTERED')) {
                $device->delete();
                return;
            }

            Log::warning('FCM push failed', ['status' => $response->status(), 'body' => $response->body()]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
