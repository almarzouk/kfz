<?php

namespace App\Http\Controllers;

use App\Domain\Messaging\CommunicationLogger;
use App\Models\Communication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SevenIoWebhookController extends Controller
{
    public function __invoke(Request $request, CommunicationLogger $communicationLogger): JsonResponse
    {
        $secret = (string) config('sms.seven_io.webhook_secret');

        if ($secret !== '' && $request->header('X-Webhook-Secret') !== $secret) {
            abort(401);
        }

        $messageId = (string) ($request->input('msg_id') ?? $request->input('id') ?? '');
        $status = strtolower((string) ($request->input('status') ?? $request->input('dlr_status') ?? ''));

        if ($messageId === '') {
            return response()->json(['data' => ['ignored' => true]]);
        }

        $communication = Communication::query()
            ->withoutGlobalScopes()
            ->where('provider_message_id', $messageId)
            ->first();

        if ($communication === null) {
            return response()->json(['data' => ['ignored' => true]]);
        }

        if (in_array($status, ['delivered', 'ok', 'success'], true)) {
            $communicationLogger->markDelivered($communication, 'delivered');
        } elseif (in_array($status, ['failed', 'error', 'expired', 'rejected'], true)) {
            $communication->update(['delivery_status' => 'failed']);
        }

        return response()->json(['data' => ['updated' => true]]);
    }
}
