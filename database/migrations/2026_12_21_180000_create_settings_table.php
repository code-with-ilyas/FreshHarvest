<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Key-value settings table (shop name, phone, address, email, logo).
 *
 * MySQL-safe: the unique key uses an explicit short name (MySQL caps
 * identifiers at 64 chars; SQLite does not, so the test suite guards this).
 * Resumable: guarded with hasTable so a half-failed run can be re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique('settings_key_unique');
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
