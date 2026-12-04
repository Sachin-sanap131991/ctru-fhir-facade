<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

use App\Fhir\Instant;

/**
 * The 24-hour statutory clock for Serious Adverse Events (NDCT Rules 2019).
 *
 * Rules, in order:
 *   1. Non-serious events are outside the SAE clock → NOT_APPLICABLE.
 *   2. Missing timestamps, timestamps without a UTC offset, or a report dated
 *      before the event → UNVERIFIABLE. Compliance cannot be proven, so the
 *      event is escalated rather than assumed fine.
 *   3. Latency is measured in whole seconds between absolute instants, so mixed
 *      offsets (e.g. occurred in IST, reported in UTC) compare correctly.
 *   4. Latency ≤ window → COMPLIANT. Exactly 24h00m00s is compliant ("within 24
 *      hours"); one second more is LATE_DISPATCH.
 *
 * Pure and stateless: no I/O, so every edge case is unit-testable.
 */
final readonly class SaeReportingClock
{
    public function __construct(private int $windowHours) {}

    public function assess(bool $isSerious, ?string $occurredAt, ?string $reportedAt): ClockAssessment
    {
        if (! $isSerious) {
            return new ClockAssessment(ComplianceStatus::NotApplicable, 'Non-serious event: the SAE reporting clock does not apply.');
        }

        $occurred = Instant::tryParse($occurredAt);
        $reported = Instant::tryParse($reportedAt);

        if ($occurred === null || $reported === null) {
            $field = $occurred === null ? 'occurred_at' : 'reported_at';

            return new ClockAssessment(ComplianceStatus::Unverifiable, "{$field} is missing or is not an ISO-8601 timestamp with a UTC offset.");
        }

        $latencySeconds = $reported->getTimestamp() - $occurred->getTimestamp();

        if ($latencySeconds < 0) {
            return new ClockAssessment(ComplianceStatus::Unverifiable, 'reported_at is earlier than occurred_at.');
        }

        $limitSeconds = $this->windowHours * 3600;
        $status = $latencySeconds <= $limitSeconds ? ComplianceStatus::CompliantWithin24h : ComplianceStatus::LateDispatch;

        return new ClockAssessment(
            $status,
            sprintf('Reported %d s (%.2f h) after occurrence; statutory limit is %d h.', $latencySeconds, $latencySeconds / 3600, $this->windowHours),
            $latencySeconds,
        );
    }
}
