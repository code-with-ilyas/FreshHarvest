<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('employees') && !Schema::hasColumn('employees','photo')) {
            Schema::table('employees', fn (Blueprint $t) => $t->string('photo')->nullable());
        }
        if (Schema::hasTable('salary_payments') && !Schema::hasColumn('salary_payments','type')) {
            Schema::table('salary_payments', fn (Blueprint $t) => $t->string('type',20)->default('salary'));
        }
    }
    public function down(): void {
        if (Schema::hasColumn('employees','photo')) Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('photo'));
        if (Schema::hasColumn('salary_payments','type')) Schema::table('salary_payments', fn (Blueprint $t) => $t->dropColumn('type'));
    }
};
