<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revenue_entries', function (Blueprint $table): void {
            $table->unsignedBigInteger('tab_id')->nullable()->after('booking_request_id');
            $table->unique(['tenant_id', 'tab_id']);
        });

        Schema::table('commission_entries', function (Blueprint $table): void {
            $table->unsignedBigInteger('tab_id')->nullable()->after('booking_request_id');
            $table->unique(['tenant_id', 'tab_id']);
            $table->unsignedBigInteger('booking_request_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('commission_entries', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'tab_id']);
            $table->dropColumn('tab_id');
            $table->unsignedBigInteger('booking_request_id')->nullable(false)->change();
        });

        Schema::table('revenue_entries', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'tab_id']);
            $table->dropColumn('tab_id');
        });
    }
};
