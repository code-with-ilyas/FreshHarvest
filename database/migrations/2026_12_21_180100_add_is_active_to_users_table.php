<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff accounts can be deactivated (a pharmacist leaves, a cashier's
 * account is suspended) without deleting their history. Inactive users
 * cannot log in — enforced in LoginRequest.
 *
 * Resumable: guarded with hasColumn so re-running after a partial
 * failure completes instead of erroring.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->index('users_is_active_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
