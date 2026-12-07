<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class ProblemJsonRenderer
{
    public function render(Request $request, Throwable $e): ?JsonResponse
    {
        if (! $this->wantsProblemJson($request)) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return $this->problem(
                status: $e->status,
                title: $e->status === 422 ? 'Validation Failed' : 'Request Error',
                detail: $e->getMessage() ?: 'The request could not be processed.',
                type: 'https://werkstatt-os.de/problems/validation',
                errors: $e->errors(),
            );
        }

        if ($e instanceof FeatureDisabledException) {
            return $this->problem(
                status: 403,
                title: 'Feature Not Available',
                detail: $e->getMessage() ?: 'This feature is not included in your current plan.',
                type: 'https://werkstatt-os.de/problems/feature-disabled',
                extensions: ['feature' => $e->feature],
            );
        }

        if ($e instanceof UsageLimitExceededException) {
            return $this->problem(
                status: 402,
                title: 'Plan Limit Reached',
                detail: $e->getMessage() ?: 'Plan limit reached.',
                type: 'https://werkstatt-os.de/problems/usage-limit',
                extensions: [
                    'metric' => $e->metric,
                    'limit' => $e->limit,
                    'usage' => $e->usage,
                ],
            );
        }

        if ($e instanceof AuthenticationException) {
            return $this->problem(
                status: 401,
                title: 'Unauthenticated',
                detail: $e->getMessage() ?: 'Unauthenticated.',
                type: 'https://werkstatt-os.de/problems/unauthenticated',
            );
        }

        if ($e instanceof UnauthorizedException || $e instanceof AuthorizationException) {
            return $this->problem(
                status: 403,
                title: 'Forbidden',
                detail: $e->getMessage() ?: 'You do not have permission to perform this action.',
                type: 'https://werkstatt-os.de/problems/forbidden',
            );
        }

        if ($e instanceof NotFoundHttpException) {
            return $this->problem(
                status: 404,
                title: 'Not Found',
                detail: 'The requested resource was not found.',
                type: 'https://werkstatt-os.de/problems/not-found',
            );
        }

        if ($e instanceof HttpExceptionInterface) {
            return $this->problem(
                status: $e->getStatusCode(),
                title: class_basename($e),
                detail: $e->getMessage() ?: 'An error occurred.',
                type: 'https://werkstatt-os.de/problems/http',
            );
        }

        return null;
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     * @param  array<string, mixed>|null  $extensions
     */
    private function problem(
        int $status,
        string $title,
        string $detail,
        string $type,
        ?array $errors = null,
        ?array $extensions = null,
    ): JsonResponse {
        $payload = Arr::where([
            'type' => $type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'errors' => $errors,
            ...($extensions ?? []),
        ], fn ($value) => $value !== null);

        return response()->json($payload, $status, [
            'Content-Type' => 'application/problem+json',
        ]);
    }

    private function wantsProblemJson(Request $request): bool
    {
        if ($request->is('api/*')) {
            return true;
        }

        return $request->expectsJson();
    }
}
