<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recurring bookings and panel-made bookings (docs/planos/agenda-recorrente-e-encaixe, spec section 5).
 *
 * `booking_series` groups the occurrences of a recurring booking. On `booking_requests`, `series_id` links an
 * occurrence to its series, `is_fit_in` marks a booking squeezed in outside the grid, and `created_by_user_id` is the
 * panel user who made it (null = the public link).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->string('periodicity', 12);
            $table->unsignedTinyInteger('occurrences');
            $table->date('starts_on');
            $table->timestamps();

            $table->index(['tenant_id', 'staff_id']);
        });

        Schema::table('booking_requests', function (Blueprint $table): void {
            $table->foreignId('series_id')->nullable()->constrained('booking_series')->nullOnDelete();
            $table->boolean('is_fit_in')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['tenant_id', 'series_id']);
        });
    }

    public function down(): void
    {
        Schema::table('booking_requests', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'series_id']);
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn('is_fit_in');
            $table->dropConstrainedForeignId('series_id');
        });
        Schema::dropIfExists('booking_series');
    }
};
