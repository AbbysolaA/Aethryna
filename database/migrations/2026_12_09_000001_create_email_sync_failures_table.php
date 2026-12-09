<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contacts that did not reach EmailOctopus.
 *
 * The sync fails soft on purpose (a mailing-list hiccup must never stop
 * someone signing up), but it failed silently too: a person could be
 * missing from EmailOctopus with nothing to show it but a log line. Each
 * failure is now kept, with what was being sent, so it shows on the
 * dashboard and can be retried.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_sync_failures', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->json('fields')->nullable();
            $table->json('tags')->nullable();
            $table->string('reason', 500)->nullable();
            $table->unsignedInteger('attempts')->default(1);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['resolved_at', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_sync_failures');
    }
};
