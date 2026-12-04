<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

use App\Fhir\Instant;

/**
 * SAE 24h reporting clock (NDCT Rules 2019).
 *
 * - non-serious: clock doesn't apply
 * - bad/missing timestamps or report before event: UNVERIFIABLE (we can't prove
 *   it was on time, so it gets escalated too)
 * - otherwise compare in seconds on UTC epoch, so IST vs UTC inputs just work.
 *   Exactly 24:00:00 counts as on time, 24:00:01 is late.
 *
 * No I/O here on purpose, makes the edge cases easy to unit test.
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
