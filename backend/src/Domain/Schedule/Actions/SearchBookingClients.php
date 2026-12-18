<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Data\AgendaScopeData;
use Domain\Schedule\Data\ClientSuggestionData;
use Domain\Schedule\Models\BookingRequest;
use Spatie\LaravelData\DataCollection;

/**
 * Previous clients of the unit found by name or WhatsApp, one per WhatsApp: name and WhatsApp of the latest booking,
 * e-mail of the latest booking of that WhatsApp that has one (a newer booking without e-mail does not erase it), at most 10.
 * Reads only booking_requests (tenant-scoped) inside the agenda scope; the global clients table is never read.
 * One query: the latest matching booking id per WhatsApp is a derived table and the e-mail a correlated subquery,
 * both under the tenant and agenda scopes. The LIKE has no index (small volume, not measured).
 */
final class SearchBookingClients
{
    private const LIMIT = 10;

    /** The WhatsApp is only searched when the term has at least this many digits (1 digit would match almost any phone). */
    private const MIN_PHONE_DIGITS = 2;

    /** Escape character for LIKE (portable: the same on SQLite and MySQL). */
    private const ESCAPE = '!';

    /** @return DataCollection<int, ClientSuggestionData> */
    public function handle(string $term, AgendaScopeData $scope): DataCollection
    {
        $name = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $digits = preg_replace('/\D/', '', $term) ?? '';

        $latestPerWhatsapp = BookingRequest::query()
            ->visibleTo($scope)
            ->where(function ($query) use ($name, $digits): void {
                $query->whereRaw("client_name LIKE ? ESCAPE '".self::ESCAPE."'", [$name]);
                if (strlen($digits) >= self::MIN_PHONE_DIGITS) {
                    $query->orWhereRaw("client_whatsapp LIKE ? ESCAPE '".self::ESCAPE."'", ['%'.$digits.'%']);
                }
            })
            ->selectRaw('client_whatsapp, MAX(id) AS latest_id')
            ->groupBy('client_whatsapp');

        $latestEmail = BookingRequest::query()
            ->visibleTo($scope)
            ->select('client_email')
            ->whereColumn('client_whatsapp', 'latest.client_whatsapp')
            ->where('client_email', '!=', '')
            ->orderByDesc('id')
            ->limit(1);

        $rows = BookingRequest::query()
            ->joinSub($latestPerWhatsapp, 'latest', 'latest.latest_id', '=', 'booking_requests.id')
            ->select(['booking_requests.client_name', 'booking_requests.client_whatsapp'])
            ->addSelect(['latest_email' => $latestEmail])
            ->orderBy('booking_requests.client_name')
            ->limit(self::LIMIT)
            ->get();

        return ClientSuggestionData::collect(
            $rows->map(fn (BookingRequest $row): ClientSuggestionData => new ClientSuggestionData(
                name: $row->client_name,
                whatsapp: $row->client_whatsapp,
                email: (string) ($row->latest_email ?? ''),
            ))->all(),
            DataCollection::class,
        );
    }
}
