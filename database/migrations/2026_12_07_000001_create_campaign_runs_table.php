<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One press of "Send" on the Campaigns page.
 *
 * The emails themselves go out a batch a minute from the scheduler, so the
 * run is the record of the decision and of how far it has got. Who has
 * already had an email is still decided by the per-address tables the
 * commands use (panel_recap_sends, broadcast_sends, speaker_invite_sent_at),
 * so the page and the commands can never email the same person twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_runs', function (Blueprint $table) {
            $table->id();
            $table->string('campaign_key');
            $table->string('title');
            $table->string('status')->default('queued'); // queued, sending, done, cancelled
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_runs');
    }
};
