<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('booking_request_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('client_name', 80)->nullable();
            $table->string('customer_type', 20)->default('client');
            $table->string('status', 10)->default('open');
            $table->date('date');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->unsignedInteger('discount_in_cents')->default(0);
            $table->unsignedInteger('subtotal_in_cents')->default(0);
            $table->unsignedInteger('tip_in_cents')->default(0);
            $table->unsignedInteger('total_in_cents')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'booking_request_id']);
            $table->index(['tenant_id', 'status', 'date'], 'tabs_tenant_status_date_index');
        });

        Schema::create('tab_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tab_id')->constrained('tabs')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('name', 120);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('list_price_in_cents');
            $table->unsignedInteger('charged_in_cents');
            $table->boolean('is_courtesy')->default(false);
            $table->unsignedInteger('discount_in_cents')->default(0);
            $table->unsignedInteger('tab_discount_share_in_cents')->default(0);
            $table->unsignedInteger('cost_in_cents')->default(0);
            $table->timestamps();

            $table->index('tab_id');
        });

        Schema::create('tab_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tab_id')->constrained('tabs')->cascadeOnDelete();
            $table->string('method', 10);
            $table->string('card_brand', 20)->nullable();
            $table->string('card_kind', 10)->nullable();
            $table->unsignedInteger('amount_in_cents');
            $table->timestamps();

            $table->index('tab_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tab_payments');
        Schema::dropIfExists('tab_items');
        Schema::dropIfExists('tabs');
    }
};
