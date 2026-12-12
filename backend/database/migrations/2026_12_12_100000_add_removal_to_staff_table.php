<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Removidos" bin (docs/decisoes/0010): removing a barber turns the row off and stamps removed_at; the row is never
 * deleted (commission_entries cascade from it). A row turned off by a unit move has no removed_at (docs/decisoes/0003).
 * removed_by is a plain user id, without FK, so deleting the user never blocks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->timestamp('removed_at')->nullable()->after('active');
            $table->unsignedBigInteger('removed_by')->nullable()->after('removed_at');
            $table->index(['tenant_id', 'active', 'removed_at']);
        });

        $this->backfill();
    }

    /** Rows already inactive and not tied to any move are removals: removed_at = updated_at. */
    public function backfill(): void
    {
        DB::table('staff')
            ->where('active', false)
            ->whereNull('removed_at')
            ->whereNotExists(fn ($moves) => $moves->selectRaw('1')->from('staff_moves')
                ->where(fn ($either) => $either
                    ->whereColumn('staff_moves.from_staff_id', 'staff.id')
                    ->orWhereColumn('staff_moves.to_staff_id', 'staff.id')))
            ->update(['removed_at' => DB::raw('COALESCE(updated_at, created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'active', 'removed_at']);
            $table->dropColumn(['removed_at', 'removed_by']);
        });
    }
};
