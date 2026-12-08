<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner briefs, kept rather than only emailed.
 *
 * The "Send us a brief" form on /partners used to send an email and keep
 * nothing, so there was no way to see which briefs were waiting, which
 * needed a question answered, which had been matched to a track, or who was
 * reviewing the result. Each brief is now a record that moves through those
 * stages, with a history of what happened to it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_briefs', function (Blueprint $table) {
            $table->id();
            $table->string('organisation');
            $table->string('contact_name');
            $table->string('email');
            // What the partner chose on the form; matched_track is our call.
            $table->string('requested_track')->nullable();
            $table->text('message');
            $table->string('status')->default('new'); // new, needs_answer, ready, matched, declined
            $table->string('matched_track')->nullable();
            $table->string('cohort')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('open_question')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('email');
        });

        Schema::create('partner_brief_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_brief_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind')->default('note'); // note, email, change
            $table->string('subject')->nullable();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_brief_notes');
        Schema::dropIfExists('partner_briefs');
    }
};
