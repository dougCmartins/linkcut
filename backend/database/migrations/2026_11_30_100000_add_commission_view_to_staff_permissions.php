<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a barber sees of their own commission, chosen by the owner (owner, 30/11): nothing, only the final value, or
 * everything (base, percent and the discounts). Barbers who could see their commission keep seeing the final value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            $table->string('commission_view', 8)->default('none');
        });
        DB::table('staff_permissions')->where('see_own_commission', true)->update(['commission_view' => 'final']);
    }

    public function down(): void
    {
        Schema::table('staff_permissions', function (Blueprint $table): void {
            $table->dropColumn('commission_view');
        });
    }
};
