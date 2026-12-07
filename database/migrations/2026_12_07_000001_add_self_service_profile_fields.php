<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Add only profile fields missing from the existing account and intern schemas. */
return new class extends Migration
{
    /**
     * Add staff phone, private photo reference and optional intern emergency contact fields.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('users', /**
         * Add account-level fields.
         *
         * @param Blueprint $table
         * @return void
         */ function (Blueprint $table): void {
            $table->string('phone', 20)->nullable();
            $table->string('profile_photo_path')->nullable();
        });

        Schema::table('interns', /**
         * Add fields reserved for interns.
         *
         * @param Blueprint $table
         * @return void
         */ function (Blueprint $table): void {
            $table->string('emergency_contact_name', 100)->nullable();
            $table->string('emergency_contact_relationship', 100)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
        });
    }

    /**
     * Remove the fields owned by this migration.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('interns', /**
         * Drop emergency contact fields.
         *
         * @param Blueprint $table
         * @return void
         */ function (Blueprint $table): void {
            $table->dropColumn(['emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_phone']);
        });

        Schema::table('users', /**
         * Drop the added account fields.
         *
         * @param Blueprint $table
         * @return void
         */ function (Blueprint $table): void {
            $table->dropColumn(['phone', 'profile_photo_path']);
        });
    }
};
