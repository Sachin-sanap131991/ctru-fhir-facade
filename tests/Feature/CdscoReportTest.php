<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\SaeEscalationRequired;
use App\Models\AdverseEvent;
use App\Services\Cdsco\ComplianceStatus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\FhirTestCase;

/**
 * Required test 2 (end to end): POST /fhir/AdverseEvent/$report-cdsco.
 */
final class CdscoReportTest extends FhirTestCase
{
    #[Test]
    public function an_sae_reported_after_24_hours_is_flagged_late_and_escalated(): void
    {
        Event::fake([SaeEscalationRequired::class]);

        $parameters = $this->reportToCdsco('ae-902')->assertOk()->json();

        $this->assertSame('Parameters', $parameters['resourceType']);
        $this->assertSame('LATE_DISPATCH', self::parameter($parameters, 'compliance_status'));
        $this->assertSame(51.75, self::parameter($parameters, 'latency_hours'));
        $this->assertTrue(self::parameter($parameters, 'escalated'));

        Event::assertDispatched(
            SaeEscalationRequired::class,
            fn (SaeEscalationRequired $event): bool => $event->adverseEventId === 'ae-902'
                && $event->assessment->status === ComplianceStatus::LateDispatch,
        );
    }

    #[Test]
    public function an_sae_reported_within_24_hours_is_compliant_and_not_escalated(): void
    {
        Event::fake([SaeEscalationRequired::class]);

        $parameters = $this->reportToCdsco('ae-901')->assertOk()->json();

        $this->assertSame('COMPLIANT_WITHIN_24H', self::parameter($parameters, 'compliance_status'));
        $this->assertSame(5.75, self::parameter($parameters, 'latency_hours'));
        $this->assertFalse(self::parameter($parameters, 'escalated'));
        Event::assertNotDispatched(SaeEscalationRequired::class);
    }

    #[Test]
    public function the_escalation_alert_is_written_to_the_escalation_log(): void
    {
        $channel = Log::spy();
        Log::shouldReceive('channel')->with('escalation')->andReturn($channel);

        $this->reportToCdsco('ae-902')->assertOk();

        $channel->shouldHaveReceived('critical')->withArgs(
            fn (string $message, array $context): bool => $context['adverse_event_id'] === 'ae-902'
                && $context['compliance_status'] === 'LATE_DISPATCH',
        );
    }

    #[Test]
    public function the_computed_latency_is_used_even_when_the_source_value_is_wrong(): void
    {
        Event::fake([SaeEscalationRequired::class]);
        Log::spy();
        AdverseEvent::query()->whereKey('ae-902')->update(['statutory_clock_hours' => 3.0]);

        $parameters = $this->reportToCdsco('ae-902')->assertOk()->json();

        $this->assertSame('LATE_DISPATCH', self::parameter($parameters, 'compliance_status'));
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message, array $context): bool => $context['declared_hours'] === 3.0
                && $context['computed_hours'] === 51.75,
        );
    }

    #[Test]
    public function an_unknown_adverse_event_returns_a_404_operation_outcome(): void
    {
        $this->reportToCdsco('ae-404')
            ->assertNotFound()
            ->assertJsonPath('resourceType', 'OperationOutcome')
            ->assertJsonPath('issue.0.code', 'not-found');
    }

    #[Test]
    public function a_malformed_request_returns_a_400_operation_outcome(): void
    {
        $this->postJson('/fhir/AdverseEvent/$report-cdsco', ['resourceType' => 'Bundle'], ['X-Caller-Id' => 'cdsco-dispatcher'])
            ->assertBadRequest()
            ->assertJsonPath('resourceType', 'OperationOutcome')
            ->assertJsonPath('issue.0.code', 'invalid');
    }
}
