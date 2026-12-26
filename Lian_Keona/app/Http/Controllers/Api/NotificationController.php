<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class NotificationController extends Controller
{
    private const LATEST = 25;

    /**
     * @return array{data: Collection<int, array<string, mixed>>}
     */
    public function index(Request $request): array
    {
        return ['data' => $request->user()->notifications()->where('channel', 'in-app')->latest('id')->limit(self::LATEST)->get()
            ->map(fn (Notification $notification): array => [
                'id' => (string) $notification->id,
                'type' => Notification::LABELS[$notification->type] ?? $notification->type,
                'time' => $notification->sent_at->format('m/d/Y, g:i A'),
                'message' => $notification->message,
                'isUnread' => $notification->isUnread(),
            ])];
    }

    public function read(Request $request, int $notification): Response
    {
        $request->user()->notifications()->findOrFail($notification)->update(['status' => 'read']);

        return response()->noContent();
    }
}
