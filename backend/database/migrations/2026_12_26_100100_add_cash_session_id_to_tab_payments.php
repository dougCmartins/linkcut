<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tab_payments', function (Blueprint $table): void {
            // No foreign key: the cash session belongs to another domain.
            $table->unsignedBigInteger('cash_session_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('tab_payments', function (Blueprint $table): void {
            $table->dropIndex(['cash_session_id']);
            $table->dropColumn('cash_session_id');
        });
    }
};
