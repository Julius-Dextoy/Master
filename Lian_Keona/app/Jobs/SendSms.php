<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\SmsGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Only a message that the gateway refused because of its rate limit is sent again. After any other
 * problem the borrower may already have received it, so it is marked as failed instead.
 */
class SendSms implements ShouldQueue
{
    use Queueable;

    private const RETRY_SECONDS = 60;

    public int $tries = 10;

    public int $maxExceptions = 1;

    public function __construct(private int $notificationId) {}

    public function handle(SmsGateway $gateway): void
    {
        $sms = Notification::find($this->notificationId);

        if ($sms === null || $sms->status !== 'pending' || $sms->gateway_id !== null) {
            return;
        }

        try {
            $response = $gateway->send($sms->contact_no, $sms->message);
        } catch (ConnectionException) {
            Log::warning("SMS {$sms->id}: the gateway did not answer.");
            $sms->update(['status' => 'failed']);

            return;
        }

        if ($response->tooManyRequests()) {
            $this->release(self::RETRY_SECONDS);

            return;
        }

        $result = $gateway->read($response);

        if ($result['status'] === 'failed') {
            Log::warning("SMS {$sms->id}: the gateway refused the message (HTTP {$response->status()}).");
        }

        $sms->update([
            'status' => $result['status'],
            'gateway_id' => $result['id'],
            'sent_at' => $result['status'] === 'failed' ? null : now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Notification::whereKey($this->notificationId)->where('status', 'pending')->whereNull('gateway_id')->update(['status' => 'failed']);
    }
}
