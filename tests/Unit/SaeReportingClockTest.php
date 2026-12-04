<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Cdsco\ComplianceStatus;
use App\Services\Cdsco\SaeReportingClock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Required test 2 (unit level): the 24-hour SAE clock and its edge cases.
 */
final class SaeReportingClockTest extends TestCase
{
    private SaeReportingClock $clock;

    protected function setUp(): void
    {
        $this->clock = new SaeReportingClock(windowHours: 24);
    }

    /**
     * @return iterable<string, array{bool, ?string, ?string, ComplianceStatus}>
     */
    public static function cases(): iterable
    {
        yield 'seed ae-901: 5.75 h' => [true, '2026-03-12T14:30:00Z', '2026-03-12T20:15:00Z', ComplianceStatus::CompliantWithin24h];
        yield 'seed ae-902: 51.75 h' => [true, '2026-03-18T08:00:00Z', '2026-03-20T11:45:00Z', ComplianceStatus::LateDispatch];
        yield '30 h is late' => [true, '2026-03-01T00:00:00Z', '2026-03-02T06:00:00Z', ComplianceStatus::LateDispatch];
        yield 'exactly 24 h is compliant' => [true, '2026-03-01T10:00:00Z', '2026-03-02T10:00:00Z', ComplianceStatus::CompliantWithin24h];
        yield '24 h + 1 s is late' => [true, '2026-03-01T10:00:00Z', '2026-03-02T10:00:01Z', ComplianceStatus::LateDispatch];
        // 09:00 IST = 03:30 UTC, so this is 23.5 h, not the 18 h a naive diff suggests.
        yield 'mixed offsets, IST to UTC' => [true, '2026-03-01T09:00:00+05:30', '2026-03-02T03:00:00Z', ComplianceStatus::CompliantWithin24h];
        // 02:00 IST = 20:30 UTC the day before, so this is 30.5 h.
        yield 'mixed offsets crossing midnight' => [true, '2026-03-02T02:00:00+05:30', '2026-03-03T03:00:00Z', ComplianceStatus::LateDispatch];
        yield 'non-serious, even if late' => [false, '2026-03-01T00:00:00Z', '2026-03-10T00:00:00Z', ComplianceStatus::NotApplicable];
        yield 'missing occurred_at' => [true, null, '2026-03-01T00:00:00Z', ComplianceStatus::Unverifiable];
        yield 'missing reported_at' => [true, '2026-03-01T00:00:00Z', null, ComplianceStatus::Unverifiable];
        yield 'no UTC offset is ambiguous' => [true, '2026-03-01T10:00:00', '2026-03-01T12:00:00Z', ComplianceStatus::Unverifiable];
        yield 'impossible calendar date' => [true, '2026-02-30T10:00:00Z', '2026-03-01T12:00:00Z', ComplianceStatus::Unverifiable];
        yield 'report before event' => [true, '2026-03-02T00:00:00Z', '2026-03-01T00:00:00Z', ComplianceStatus::Unverifiable];
    }

    #[Test]
    #[DataProvider('cases')]
    public function it_classifies_reporting_latency(bool $serious, ?string $occurredAt, ?string $reportedAt, ComplianceStatus $expected): void
    {
        $this->assertSame($expected, $this->clock->assess($serious, $occurredAt, $reportedAt)->status);
    }

    #[Test]
    public function it_computes_latency_from_the_timestamps(): void
    {
        $assessment = $this->clock->assess(true, '2026-03-18T08:00:00Z', '2026-03-20T11:45:00Z');

        $this->assertSame(186_300, $assessment->latencySeconds);
        $this->assertSame(51.75, $assessment->latencyHours());
    }

    #[Test]
    public function only_breaches_and_unprovable_cases_escalate(): void
    {
        $this->assertTrue(ComplianceStatus::LateDispatch->requiresEscalation());
        $this->assertTrue(ComplianceStatus::Unverifiable->requiresEscalation());
        $this->assertFalse(ComplianceStatus::CompliantWithin24h->requiresEscalation());
        $this->assertFalse(ComplianceStatus::NotApplicable->requiresEscalation());
    }
}
