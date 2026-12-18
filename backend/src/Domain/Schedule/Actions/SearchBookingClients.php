<?php

declare(strict_types=1);

namespace Domain\Schedule\Actions;

use Domain\Schedule\Data\AgendaScopeData;
use Domain\Schedule\Data\ClientSuggestionData;
use Domain\Schedule\Models\BookingRequest;
use Spatie\LaravelData\DataCollection;

/**
 * Previous clients of the unit found by name or WhatsApp, one per WhatsApp (the latest booking wins), at most 10.
 * Reads only booking_requests (tenant-scoped) inside the agenda scope; the global clients table is never read.
 * One query: the latest matching booking id per WhatsApp is a subquery. The LIKE has no index (small volume, not measured).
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
            ->selectRaw('MAX(id)')
            ->groupBy('client_whatsapp');

        $rows = BookingRequest::query()
            ->select(['client_name', 'client_whatsapp', 'client_email'])
            ->whereIn('id', $latestPerWhatsapp)
            ->orderBy('client_name')
            ->limit(self::LIMIT)
            ->get();

        return ClientSuggestionData::collect(
            $rows->map(fn (BookingRequest $row): ClientSuggestionData => new ClientSuggestionData(
                name: $row->client_name,
                whatsapp: $row->client_whatsapp,
                email: $row->client_email,
            ))->all(),
            DataCollection::class,
        );
    }
}
