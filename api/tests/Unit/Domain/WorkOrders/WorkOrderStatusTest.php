<?php

use App\Domain\WorkOrders\States\WorkOrderStatus;

test('work order status legal transition matrix matches policy', function () {
    $legal = WorkOrderStatus::legalTransitions();

    expect($legal)->toContain(['anfrage', 'termin_geplant'])
        ->and($legal)->toContain(['anfrage', 'fahrzeug_angenommen'])
        ->and($legal)->toContain(['anfrage', 'storniert'])
        ->and($legal)->toContain(['kva_versendet', 'abgelehnt'])
        ->and($legal)->toContain(['fertig_zur_abholung', 'abgeschlossen'])
        ->and($legal)->not->toContain(['diagnose', 'anfrage'])
        ->and($legal)->not->toContain(['abgeschlossen', 'anfrage'])
        ->and($legal)->not->toContain(['storniert', 'anfrage']);
});

test('work order status rejects illegal transitions', function () {
    expect(WorkOrderStatus::Abgeschlossen->canTransitionTo(WorkOrderStatus::Anfrage))->toBeFalse()
        ->and(WorkOrderStatus::Diagnose->canTransitionTo(WorkOrderStatus::Anfrage))->toBeFalse()
        ->and(WorkOrderStatus::Anfrage->canTransitionTo(WorkOrderStatus::InArbeit))->toBeTrue()
        ->and(WorkOrderStatus::KvaVersendet->canTransitionTo(WorkOrderStatus::Abgelehnt))->toBeTrue()
        ->and(WorkOrderStatus::Anfrage->canTransitionTo(WorkOrderStatus::Abgelehnt))->toBeFalse();
});
