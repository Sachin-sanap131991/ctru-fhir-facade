<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only, hash-chained audit trail for regulatory exports.
 *
 * Immutability is enforced twice: the Eloquent model refuses updates/deletes, and
 * database triggers reject UPDATE/DELETE even from raw SQL. The hash chain then
 * makes any change that bypasses both (e.g. editing the file) detectable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('recorded_at');
            $table->string('caller');
            $table->string('action');
            $table->string('request_method', 10);
            $table->string('request_path');
            $table->unsignedSmallInteger('response_status');
            $table->char('payload_sha256', 64);
            $table->char('previous_hash', 64);
            $table->char('entry_hash', 64)->unique();
        });

        // Triggers are written for SQLite, the store this service ships with.
        // A PostgreSQL deployment would use an equivalent plpgsql trigger.
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER audit_logs_block_update BEFORE UPDATE ON audit_logs
                BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END;
            SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER audit_logs_block_delete BEFORE DELETE ON audit_logs
                BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END;
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
