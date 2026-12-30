<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Services\SmsGateway;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;

#[Signature('sms:refresh-status')]
#[Description('Ask the SMS gateway whether the messages in transit were delivered to the network')]
class RefreshSmsStatuses extends Command
{
    /** The gateway allows 30 of these requests a minute. */
    private const PER_RUN = 25;

    public function handle(SmsGateway $gateway): int
    {
        if (! $gateway->isConnected()) {
            return self::SUCCESS;
        }

        $messages = Notification::where('channel', 'sms')->where('status', 'pending')->whereNotNull('gateway_id')
            ->where('created_at', '>=', now()->subDays(3))->oldest('updated_at')->limit(self::PER_RUN)->get();

        foreach ($messages as $sms) {
            try {
                $response = $gateway->find($sms->gateway_id);
            } catch (ConnectionException) {
                $this->warn('The SMS gateway did not answer.');

                break;
            }

            if ($response->successful()) {
                $result = $gateway->read($response);
                $sms->update(['status' => $result['id'] === null ? 'pending' : $result['status']]);
            }

            $sms->touch();
        }

        return self::SUCCESS;
    }
}
