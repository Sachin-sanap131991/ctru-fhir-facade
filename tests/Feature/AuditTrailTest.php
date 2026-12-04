<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Audit\AuditTrail;
use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\FhirTestCase;

/**
 * Audit interceptor: who, what, when and a SHA-256 of exactly what was sent.
 */
final class AuditTrailTest extends FhirTestCase
{
    #[Test]
    public function each_export_is_logged_with_the_hash_of_the_exact_payload(): void
    {
        $response = $this->exportToCtri('trial-001', caller: 'ctri-sync@ctru')->assertOk();

        $expectedHash = hash('sha256', $response->getContent());
        $entry = AuditLog::query()->sole();

        $response->assertHeader('X-Payload-SHA256', $expectedHash);
        $response->assertHeader('X-Audit-Entry', (string) $entry->id);
        $this->assertSame('ctri-sync@ctru', $entry->caller);
        $this->assertSame('ctri.export', $entry->action);
        $this->assertSame('/fhir/ResearchStudy/trial-001/$export-ctri', $entry->request_path);
        $this->assertSame(200, $entry->response_status);
        $this->assertSame($expectedHash, $entry->payload_sha256);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z$/', $entry->recorded_at);
    }

    #[Test]
    public function entries_form_a_verifiable_hash_chain(): void
    {
        $this->exportToCtri('trial-001')->assertOk();
        $this->reportToCdsco('ae-901')->assertOk();
        $this->reportToCdsco('ae-902')->assertOk();

        [$first, $second, $third] = AuditLog::query()->orderBy('id')->get()->all();

        $this->assertSame(AuditTrail::GENESIS_HASH, $first->previous_hash);
        $this->assertSame($first->entry_hash, $second->previous_hash);
        $this->assertSame($second->entry_hash, $third->previous_hash);
        $this->assertNull(app(AuditTrail::class)->firstBrokenEntry());
        $this->artisan('audit:verify')->assertSuccessful();
    }

    #[Test]
    public function a_forged_entry_is_detected(): void
    {
        $this->exportToCtri('trial-001')->assertOk();

        // Inserts are allowed (append-only), so forge one that does not chain correctly.
        DB::table('audit_logs')->insert([
            ...AuditLog::query()->sole()->only(['recorded_at', 'caller', 'request_method', 'request_path', 'response_status', 'payload_sha256', 'previous_hash']),
            'action' => 'forged',
            'entry_hash' => str_repeat('f', 64),
        ]);

        $this->assertSame(2, app(AuditTrail::class)->firstBrokenEntry());
        $this->artisan('audit:verify')->assertFailed();
    }

    #[Test]
    public function entries_cannot_be_updated_or_deleted(): void
    {
        $this->exportToCtri('trial-001')->assertOk();
        $entry = AuditLog::query()->sole();

        $this->assertThrows(fn () => $entry->update(['caller' => 'someone-else']), LogicException::class);
        $this->assertThrows(fn () => $entry->delete(), LogicException::class);
        $this->assertThrows(fn () => DB::table('audit_logs')->update(['caller' => 'x']), QueryException::class, 'append-only');
        $this->assertThrows(fn () => DB::table('audit_logs')->delete(), QueryException::class, 'append-only');
    }

    #[Test]
    public function exports_without_a_caller_identity_are_refused(): void
    {
        $this->getJson('/fhir/ResearchStudy/trial-001/$export-ctri')
            ->assertUnauthorized()
            ->assertJsonPath('resourceType', 'OperationOutcome')
            ->assertJsonPath('issue.0.code', 'login');

        $this->exportToCtri('trial-001', caller: "evil\nINJECTED LOG LINE")->assertUnauthorized();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[Test]
    public function plain_reads_are_not_audited(): void
    {
        $this->getJson('/fhir/ResearchStudy/trial-001')->assertOk();

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
