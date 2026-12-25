<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daily cashier of a unit (docs/decisoes/0015-caixa-diario.md).
 *
 * One open session per tenant is enforced by the database: `open_guard` is 1 while the session is open and NULL once
 * it is closed, and it is UNIQUE per tenant. NULLs never collide on MySQL nor on SQLite, so closed sessions pile up.
 * The expected balance and the difference are signed: both may be negative.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('open');
            $table->unsignedTinyInteger('open_guard')->nullable();
            $table->date('business_date');
            $table->unsignedInteger('opening_in_cents');
            $table->string('note', 120)->nullable();
            $table->timestamp('opened_at');
            $table->unsignedBigInteger('opened_by');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->unsignedInteger('cash_sales_in_cents')->default(0);
            $table->integer('expected_in_cents')->nullable();
            $table->unsignedInteger('counted_in_cents')->nullable();
            $table->integer('difference_in_cents')->nullable();
            $table->unsignedInteger('carry_over_in_cents')->nullable();
            $table->string('closing_note', 120)->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->unsignedBigInteger('reopened_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'open_guard']);
            $table->index(['tenant_id', 'business_date', 'id']);
        });

        Schema::create('cash_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_session_id')->constrained('cash_sessions')->cascadeOnDelete();
            $table->string('kind', 12);
            $table->unsignedInteger('amount_in_cents');
            $table->string('description', 40)->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('one_off_expense_id')->nullable();
            $table->date('occurred_on');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->index('cash_session_id');
            $table->index(['tenant_id', 'occurred_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_sessions');
    }
};
