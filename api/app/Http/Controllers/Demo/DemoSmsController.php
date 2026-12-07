<?php

namespace App\Http\Controllers\Demo;

use App\Domain\Platform\Demo\DemoSmsPreview;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/demo/sms/preview — demo users only (EnsureDemoUser).
 *
 * Renders the real SMS text for a customer/appointment and returns it instead
 * of sending it. No SMS gateway is called and nothing is written.
 */
class DemoSmsController extends Controller
{
    public function preview(Request $request, DemoSmsPreview $preview): JsonResponse
    {
        $this->authorize('customers.view');

        /** @var array{type: string, customer_id?: string|null, appointment_id?: string|null, vehicle_id?: string|null, template_key?: string|null} $validated */
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(DemoSmsPreview::TYPES)],
            'customer_id' => ['nullable', 'uuid', 'required_without:appointment_id'],
            'appointment_id' => ['nullable', 'uuid'],
            'vehicle_id' => ['nullable', 'uuid'],
            'template_key' => ['nullable', 'string', 'max:100', 'required_if:type,'.DemoSmsPreview::TYPE_TEMPLATE],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('company');
        $company = $user->company;
        abort_if($company === null, 403);

        return response()->json([
            'demo_sms' => $preview->render($company, $validated),
        ]);
    }
}
