<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Same shape as the CRMS seed. hospital_patient_id lives here (it's the
// hospital-side DB) - keeping it out of API output is the facade's job.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trials', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('protocol_title');
            $table->string('sponsor_name');
            $table->string('phase');
            $table->string('status');
            $table->string('ethics_committee_approval_no');
            $table->string('ctri_registration_id')->nullable();
            $table->unsignedInteger('participating_sites_count');
            $table->unsignedInteger('target_enrollment');
            $table->dateTime('created_at');
        });

        Schema::create('trial_subjects', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('trial_id')->index();
            $table->string('hospital_patient_id');
            $table->string('subject_screening_code')->unique();
            $table->date('enrollment_date');
            $table->string('status');
            $table->string('gender')->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('site_institution');

            $table->foreign('trial_id')->references('id')->on('trials');
        });

        Schema::create('adverse_events', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('trial_id')->index();
            $table->string('subject_screening_code')->index();
            $table->text('event_description');
            $table->string('severity');
            $table->boolean('is_life_threatening')->default(false);
            // kept as text so we never lose the offset the site sent
            $table->string('occurred_at')->nullable();
            $table->string('reported_at')->nullable();
            $table->decimal('statutory_clock_hours', 8, 2)->nullable();
            $table->string('expected_compliance_status')->nullable();
            $table->boolean('cdsco_notified')->default(false);

            $table->foreign('trial_id')->references('id')->on('trials');
            $table->foreign('subject_screening_code')->references('subject_screening_code')->on('trial_subjects');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adverse_events');
        Schema::dropIfExists('trial_subjects');
        Schema::dropIfExists('trials');
    }
};
