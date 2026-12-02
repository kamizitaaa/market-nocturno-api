<?php

namespace App\Jobs;

use App\Services\Firebase\PushNotifier;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Sends a push notification AFTER the HTTP response is sent, so the app does
 * not wait for Firebase. It runs in the same process, so no queue worker is needed.
 *
 * Usage: SendPushNotification::dispatchAfterResponse([$userId], 'Title', 'Body', ['type' => 'x']);
 */
class SendPushNotification
{
    use Dispatchable;

    /**
     * @param  array<int,int>  $userIds
     * @param  array<string,mixed>  $data
     */
    public function __construct(
        public array $userIds,
        public string $title,
        public string $body,
        public array $data = [],
    ) {
    }

    public function handle(PushNotifier $push): void
    {
        $push->sendToUsers($this->userIds, $this->title, $this->body, $this->data);
    }
}
