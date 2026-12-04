<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Fhir\OperationOutcome;
use App\Http\Responses\FhirResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Any error under /fhir comes back as an OperationOutcome instead of Laravel's
 * default HTML/JSON. Exception messages only shown with APP_DEBUG on.
 */
final class FhirExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?FhirResponse
    {
        if (! $request->is('fhir', 'fhir/*')) {
            return null;
        }

        return match (true) {
            $e instanceof ValidationException => FhirResponse::of(
                OperationOutcome::error('invalid', $e->validator->errors()->all()),
                400,
            ),
            $e instanceof HttpExceptionInterface => FhirResponse::of(
                OperationOutcome::error(self::issueCode($e->getStatusCode()), [self::httpMessage($e, $request)]),
                $e->getStatusCode(),
                $e->getHeaders(),
            ),
            default => FhirResponse::of(
                OperationOutcome::error('exception', [config('app.debug') ? $e->getMessage() : 'Internal server error.']),
                500,
            ),
        };
    }

    private static function issueCode(int $status): string
    {
        return match ($status) {
            401, 403 => 'login',
            404, 410 => 'not-found',
            405 => 'not-supported',
            default => 'processing',
        };
    }

    // Route binding 404s mention the model class - show the FHIR path instead.
    private static function httpMessage(HttpExceptionInterface $e, Request $request): string
    {
        if ($e->getPrevious() instanceof ModelNotFoundException || $e->getMessage() === '') {
            return 'Resource not found: '.Str::after($request->path(), 'fhir/');
        }

        return $e->getMessage();
    }
}
