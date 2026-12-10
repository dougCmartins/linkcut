<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Actions;

use Domain\Orchestrator\StaffPhoto\Support\StaffPhotoUrls;
use Domain\Team\Actions\ListPublicStaff;
use Domain\Team\Data\PublicStaffData;
use Spatie\LaravelData\DataCollection;

/** Public barber list with photo URLs resolved in one Settings query. */
final class ListPublicStaffWithPhotos
{
    public function __construct(
        private readonly ListPublicStaff $listPublicStaff,
        private readonly StaffPhotoUrls $photoUrls,
    ) {}

    /**
     * @param  list<int>  $serviceIds
     * @return DataCollection<int, PublicStaffData>
     */
    public function handle(array $serviceIds = []): DataCollection
    {
        return $this->photoUrls->forPublicStaffList($this->listPublicStaff->handle($serviceIds));
    }
}
