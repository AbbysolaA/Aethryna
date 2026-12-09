<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Referrals, followed up.
 *
 * The /refer form saved each referral and emailed the referral inbox, but
 * there was no screen for them: the status column ("new") was never moved,
 * so nothing showed who had been contacted, who enrolled or why a referral
 * closed. These columns, and a history per referral, are what the admin
 * referrals board works from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referrals', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable()->after('assigned_to');
            $table->string('outcome')->nullable()->after('status_changed_at');
            $table->text('next_step')->nullable()->after('outcome');
            $table->date('follow_up_on')->nullable()->after('next_step');
            // When the referred person's details were removed after closing.
            $table->timestamp('details_removed_at')->nullable()->after('follow_up_on');
        });

        Schema::create('referral_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind')->default('note'); // note, email, change
            $table->string('subject')->nullable();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_notes');

        Schema::table('referrals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['status_changed_at', 'outcome', 'next_step', 'follow_up_on', 'details_removed_at']);
        });
    }
};
