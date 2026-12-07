<?php

namespace App\Http\Controllers;

use App\Domain\Portal\Actions\IssuePortalMagicLink;
use App\Models\Customer;
use App\Models\PortalToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CustomerPortalInviteController extends Controller
{
    public function store(Request $request, Customer $customer, IssuePortalMagicLink $issuePortalMagicLink): JsonResponse
    {
        $this->authorize('customers.update');

        $link = $issuePortalMagicLink->execute(
            $customer,
            PortalToken::PURPOSE_INVITE,
            sendEmail: ! $request->boolean('skip_email'),
        );

        return response()->json(['data' => $link]);
    }
}
