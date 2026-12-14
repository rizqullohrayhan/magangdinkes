<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Preserve verification history independently of submitted applications. */
return new class extends Migration
{
    /** Add the cooldown clock and unique live reservations. */
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('email_changed_at')->nullable());
        Schema::create('email_change_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('old_email');
            $t->string('new_email')->index();
            $t->string('reserved_email')->nullable()->unique();
            $t->string('confirm_token_hash', 64);
            $t->string('cancel_token_hash', 64);
            $t->foreignId('initiated_by')->constrained('users');
            $t->text('reason')->nullable();
            $t->ipAddress('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            foreach (['confirmed', 'cancelled', 'reverted'] as $event) {
                $t->timestamp($event.'_at')->nullable();
            }
            $t->timestamps();
            $t->index(['user_id', 'confirmed_at']);
        });
    }

    /** Remove only email change storage. */
    public function down(): void
    {
        Schema::dropIfExists('email_change_requests');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('email_changed_at'));
    }
};
