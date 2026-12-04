<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

/**
 * Result of running the SAE reporting clock on one event.
 */
final readonly class ClockAssessment
{
    public function __construct(
        public ComplianceStatus $status,
        public string $reason,
        public ?int $latencySeconds = null,
    ) {}

    /**
     * Latency in hours, rounded for display. Decisions use $latencySeconds.
     */
    public function latencyHours(): ?float
    {
        return $this->latencySeconds === null ? null : round($this->latencySeconds / 3600, 2);
    }
}
