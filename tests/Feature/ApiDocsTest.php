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

    #[Test]
    public function the_audit_tab_lists_entries_and_checks_the_chain(): void
    {
        $this->exportToCtri('trial-001');

        $this->getJson('/docs/audit-log')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('broken_at', null)
            ->assertJsonPath('entries.0.action', 'ctri.export')
            ->assertJsonPath('entries.0.caller', 'ctri-sync');

        $this->assertDatabaseCount('audit_logs', 1);
    }
}
