<?php

use App\Exceptions\FeatureDisabledException;
use App\Exceptions\UsageLimitExceededException;
use App\Support\Tenancy\Exceptions\TenantContextMissing;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Observability\SentryTestClient;

test('expected outcomes produce zero events and TenantContextMissing is reported', function () {
    $transport = SentryTestClient::install();

    report(ValidationException::withMessages(['email' => 'required']));
    report(new AuthenticationException);
    report(new AuthorizationException);
    report(UnauthorizedException::forPermissions(['customers.view']));
    report(new ModelNotFoundException);
    report(new NotFoundHttpException);
    report(new FeatureDisabledException('automation_builder'));
    report(new UsageLimitExceededException('customers', 1, 2));

    expect($transport->exceptionEvents())->toHaveCount(0);

    report(TenantContextMissing::forCurrentTenant());

    expect($transport->exceptionEvents())->toHaveCount(1);
});
