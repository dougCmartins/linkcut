<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Accounts deleted before the tabs were anonymized (B-0029) left the client's name in tabs.client_name.
 * Only the tabs whose appointment was already anonymized by the account deletion change, and only the name.
 * That appointment has the text below as name and no WhatsApp, e-mail, account or distance; every booking form
 * requires a valid WhatsApp, so an appointment without one was anonymized. Running it again changes nothing.
 */
return new class extends Migration
{
    private const DELETED_NAME = 'Cliente removido';

    /** What the deletion writes when the app runs in a locale without translations. */
    private const UNTRANSLATED_NAME = 'client.deleted_name';

    public function up(): void
    {
        DB::table('tabs')
            ->where('client_name', '<>', self::DELETED_NAME)
            ->whereExists(fn (Builder $booking) => $booking->selectRaw('1')
                ->from('booking_requests')
                ->whereColumn('booking_requests.id', 'tabs.booking_request_id')
                ->whereColumn('booking_requests.tenant_id', 'tabs.tenant_id')
                ->whereIn('booking_requests.client_name', [self::DELETED_NAME, self::UNTRANSLATED_NAME])
                ->where('booking_requests.client_whatsapp', '')
                ->where('booking_requests.client_email', '')
                ->whereNull('booking_requests.client_id')
                ->whereNull('booking_requests.client_distance_meters'))
            ->update(['client_name' => self::DELETED_NAME]);
    }

    public function down(): void
    {
        // Nothing to restore: the client's name was personal data and is not kept anywhere.
    }
};
