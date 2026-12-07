<?php

namespace App\Domain\People\Pdf;

use App\Domain\People\Support\BadgeTokenGenerator;
use App\Models\EmployeeProfile;
use App\Support\Pdf\GotenbergClient;
use Illuminate\Support\Facades\View;

final class RenderEmployeeBadge
{
    public function __construct(
        private readonly GotenbergClient $gotenbergClient,
        private readonly BadgeTokenGenerator $badgeTokenGenerator,
    ) {}

    public function renderPdf(EmployeeProfile $employee): string
    {
        $employee->loadMissing('user');

        if ($employee->badge_token === null) {
            throw new \RuntimeException('Badge token missing.');
        }

        $html = View::make('pdf.employee-badge', [
            'employee' => $employee,
            'badgeUrl' => $this->badgeTokenGenerator->resolveUrl($employee->badge_token),
            'qrImageUrl' => 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data='.urlencode(
                $this->badgeTokenGenerator->resolveUrl($employee->badge_token),
            ),
        ])->render();

        return $this->gotenbergClient->renderHtml($html);
    }
}
