<?php

namespace App\Http\Controllers;

use App\Domain\Platform\Billing\StripeBillingGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeBillingGateway $gateway): JsonResponse
    {
        $gateway->handleWebhook($request->getContent(), $request->header('Stripe-Signature'));

        return response()->json(['received' => true]);
    }
}
