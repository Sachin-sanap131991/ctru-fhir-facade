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
 * Renders every error under /fhir as a FHIR OperationOutcome.
 *
 * FHIR clients expect an OperationOutcome body with a matching HTTP status, never
 * an HTML page or a framework-specific JSON shape. Internal details (class names,
 * stack traces) are only included when APP_DEBUG is on.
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

    /**
     * HTTP status → FHIR issue-type code.
     */
    private static function issueCode(int $status): string
    {
        return match ($status) {
            401, 403 => 'login',
            404, 410 => 'not-found',
            405 => 'not-supported',
            default => 'processing',
        };
    }

    /**
     * A 404 from route-model binding carries the model class name; replace it with
     * the requested FHIR path so internals are not disclosed.
     */
    private static function httpMessage(HttpExceptionInterface $e, Request $request): string
    {
        if ($e->getPrevious() instanceof ModelNotFoundException || $e->getMessage() === '') {
            return 'Resource not found: '.Str::after($request->path(), 'fhir/');
        }

        return $e->getMessage();
    }
}
