<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Actions;

use Domain\Settings\Actions\ListImageUrls;
use Domain\Settings\Data\ImageIdData;
use Domain\Settings\Data\ImageIdsData;
use Domain\Team\Actions\ListPublicStaff;
use Domain\Team\Data\PublicStaffData;
use Spatie\LaravelData\DataCollection;

/** Public barber list with photo URLs resolved in one Settings query. */
final class ListPublicStaffWithPhotos
{
    public function __construct(
        private readonly ListPublicStaff $listPublicStaff,
        private readonly ListImageUrls $listImageUrls,
    ) {}

    /**
     * @param  list<int>  $serviceIds
     * @return DataCollection<int, PublicStaffData>
     */
    public function handle(array $serviceIds = []): DataCollection
    {
        $staff = $this->listPublicStaff->handle($serviceIds);
        $urls = $this->urls($staff);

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
     * @param  DataCollection<int, PublicStaffData>  $staff
     * @return array<int, string>
     */
    private function urls(DataCollection $staff): array
    {
        $ids = [];
        foreach ($staff as $member) {
            if ($member->avatar_image_id !== null) {
                $ids[] = new ImageIdData(id: $member->avatar_image_id);
            }
        }

        $byId = [];
        foreach ($this->listImageUrls->handle(new ImageIdsData(ids: new DataCollection(ImageIdData::class, $ids))) as $image) {
            $byId[$image->id] = $image->url;
        }

        return $byId;
    }
}
