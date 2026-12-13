<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Support;

use Domain\Settings\Actions\ListImageUrls;
use Domain\Settings\Data\ImageIdData;
use Domain\Settings\Data\ImageIdsData;
use Domain\Team\Data\PublicStaffData;
use Domain\Team\Data\StaffData;
use Spatie\LaravelData\DataCollection;

/** Resolves barber photo URLs via Settings\ListImageUrls (one call for the whole list). */
final class StaffPhotoUrls
{
    public function __construct(private readonly ListImageUrls $listImageUrls) {}

    public function forStaff(StaffData $staff): StaffData
    {
        return $this->forStaffList(new DataCollection(StaffData::class, [$staff]))->first();
    }

    /**
     * @param  DataCollection<int, StaffData>  $staff
     * @return DataCollection<int, StaffData>
     */
    public function forStaffList(DataCollection $staff): DataCollection
    {
        $urls = $this->urls(array_values(array_filter(
            array_map(fn (StaffData $member): ?int => $member->avatar_image_id, $staff->all()),
        )));

        $presented = [];
        foreach ($staff as $member) {
            $presented[] = new StaffData(
                id: $member->id,
                tenant_id: $member->tenant_id,
                user_id: $member->user_id,
                name: $member->name,
                avatar: $member->avatar_image_id !== null ? ($urls[$member->avatar_image_id] ?? null) : null,
                avatar_image_id: $member->avatar_image_id,
                active: $member->active,
                pending_invite: $member->pending_invite,
                permissions: $member->permissions,
                removed_at: $member->removed_at,
                phone: $member->phone,
                birthday: $member->birthday,
            );
        }

        return StaffData::collect($presented, DataCollection::class);
    }

    /**
     * @param  DataCollection<int, PublicStaffData>  $staff
     * @return DataCollection<int, PublicStaffData>
     */
    public function forPublicStaffList(DataCollection $staff): DataCollection
    {
        $urls = $this->urls(array_values(array_filter(
            array_map(fn (PublicStaffData $member): ?int => $member->avatar_image_id, $staff->all()),
        )));

        $presented = [];
        foreach ($staff as $member) {
            $presented[] = new PublicStaffData(
                id: $member->id,
                name: $member->name,
                avatar: $member->avatar_image_id !== null ? ($urls[$member->avatar_image_id] ?? null) : null,
            );
        }

        return PublicStaffData::collect($presented, DataCollection::class);
    }

    /**
     * @param  list<int>  $imageIds
     * @return array<int, string>
     */
    private function urls(array $imageIds): array
    {
        $ids = array_map(fn (int $id): ImageIdData => new ImageIdData(id: $id), $imageIds);
        $byId = [];
        foreach ($this->listImageUrls->handle(new ImageIdsData(ids: new DataCollection(ImageIdData::class, $ids))) as $image) {
            $byId[$image->id] = $image->url;
        }

        return $byId;
    }
}
