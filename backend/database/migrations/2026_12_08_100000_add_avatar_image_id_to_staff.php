<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Barber photo: staff.avatar_image_id → images (Settings). Legacy staff.avatar stays unused. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->unsignedBigInteger('avatar_image_id')->nullable()->after('avatar');
            $table->index('avatar_image_id');
        });

        // Real FK on MySQL. On SQLite, adding the FK rebuilds `staff` and changes cascade order so
        // booking_requests.staff_id RESTRICT fires before tenant cascade deletes the bookings.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('staff', function (Blueprint $table): void {
                $table->foreign('avatar_image_id')->references('id')->on('images')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->dropForeign(['avatar_image_id']);
            }
            $table->dropIndex(['avatar_image_id']);
            $table->dropColumn('avatar_image_id');
        });
    }
};
