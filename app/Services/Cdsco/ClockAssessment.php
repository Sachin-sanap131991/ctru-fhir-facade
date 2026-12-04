<?php

declare(strict_types=1);

namespace App\Services\Cdsco;

final readonly class ClockAssessment
{
    public function __construct(
        public ComplianceStatus $status,
        public string $reason,
        public ?int $latencySeconds = null,
    ) {}

    // display only - the actual decision is made on seconds
    public function latencyHours(): ?float
    {
        return $this->latencySeconds === null ? null : round($this->latencySeconds / 3600, 2);
    }
}
