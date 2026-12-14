<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hand-over of the account owner role (docs/planos/conta-e-acesso, D9).
 *
 * One `pending` transfer per organization is enforced by the database, not only by the Action:
 * `pending_organization_id` holds the organization id while the transfer is pending and NULL once it is resolved,
 * and it is UNIQUE. A plain nullable column works the same on MySQL (production) and SQLite (tests), which have no
 * partial indexes, and NULLs never collide, so resolved transfers pile up freely. Resolving a transfer must null it.
 * All three foreign keys cascade, so deleting the account (organization or its users) takes the transfers along.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ownership_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20);
            $table->unsignedBigInteger('pending_organization_id')->nullable()->unique();
            $table->timestamp('expires_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['to_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownership_transfers');
    }
};
