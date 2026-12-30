<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Semaphore (semaphore.co), an SMS provider for Philippine numbers.
 */
class SmsGateway
{
    public function isConnected(): bool
    {
        return filled(config('services.semaphore.key'));
    }

    public function send(string $number, string $message): Response
    {
        return $this->http()->asForm()->post('messages', array_filter([
            'apikey' => config('services.semaphore.key'),
            'number' => preg_replace('/^\+63/', '0', $number),
            'message' => $message,
            'sendername' => config('services.semaphore.sender'),
        ]));
    }

    public function find(string $gatewayId): Response
    {
        return $this->http()->get('messages/'.rawurlencode($gatewayId), ['apikey' => config('services.semaphore.key')]);
    }

    /**
     * Translates the first message of a gateway answer to the statuses of tbl_notifications.
     *
     * @return array{id: string|null, status: string}
     */
    public function read(Response $response): array
    {
        $message = $response->json('0');

        if ($response->failed() || ! is_array($message) || ! isset($message['message_id'])) {
            return ['id' => null, 'status' => 'failed'];
        }

        return ['id' => (string) $message['message_id'], 'status' => match (strtolower((string) ($message['status'] ?? ''))) {
            'sent' => 'sent',
            'failed', 'refunded' => 'failed',
            default => 'pending',
        }];
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.semaphore.url'))->acceptJson()->connectTimeout(5)->timeout(15);
    }
}
