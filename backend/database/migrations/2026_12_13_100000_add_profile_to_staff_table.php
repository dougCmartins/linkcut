<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Staff profile (docs/decisoes/0010): optional phone and birthday, seen only by the owner and the barber himself. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->after('name');
            $table->date('birthday')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'birthday']);
        });
    }
};
