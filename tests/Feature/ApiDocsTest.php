<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\FhirTestCase;

final class ApiDocsTest extends FhirTestCase
{
    #[Test]
    public function the_console_shows_the_sae_clock_without_writing_audit_entries(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('1 of 2 serious adverse events missed the 24-hour CDSCO window')
            ->assertSee('51.75 h')
            ->assertSee('LATE_DISPATCH')
            ->assertDontSee('MRN-');

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
