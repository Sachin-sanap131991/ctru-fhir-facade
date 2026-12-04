<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Audit\AuditTrail;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Audit interceptor for outgoing regulatory exports (CTRI, CDSCO).
 *
 * Usage in routes: ->middleware('audit.regulatory:ctri.export')
 *
 * Before the export: rejects callers that do not identify themselves.
 * After the export:  hashes the exact response body, appends an audit entry, and
 * returns the hash in `X-Payload-SHA256` so the receiver can verify integrity.
 */
final readonly class AuditRegulatoryExport
{
    /** Restricts identities to a safe charset so they cannot inject into logs. */
    private const CALLER_PATTERN = '/^[A-Za-z0-9._:@-]{1,128}$/';

    public function __construct(private AuditTrail $auditTrail) {}

    public function handle(Request $request, Closure $next, string $action): Response
    {
        $header = (string) config('fhir.caller_header');
        $caller = (string) $request->header($header, '');

        if (preg_match(self::CALLER_PATTERN, $caller) !== 1) {
            throw new UnauthorizedHttpException('Caller-Id', "Regulatory exports require a valid {$header} header.");
        }

        /** @var Response $response */
        $response = $next($request);
        $payload = (string) $response->getContent();

        $entry = $this->auditTrail->record(
            caller: $caller,
            action: $action,
            method: $request->method(),
            path: '/'.$request->path(),
            status: $response->getStatusCode(),
            payload: $payload,
        );

        $response->headers->set('X-Payload-SHA256', $entry->payload_sha256);
        $response->headers->set('X-Audit-Entry', (string) $entry->id);

        return $response;
    }
}
