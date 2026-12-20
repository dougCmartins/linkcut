<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hours of a barber for a period of dates, replacing the weekly hours inside it
 * (docs/planos/agenda-recorrente-e-encaixe, spec section 5). Overlaps are refused by the Action, under a transaction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_hour_overrides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_open')->default(true);
            $table->string('opens_at', 5)->nullable();
            $table->string('closes_at', 5)->nullable();
            $table->string('break_starts_at', 5)->nullable();
            $table->string('break_ends_at', 5)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'staff_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_hour_overrides');
    }
};
