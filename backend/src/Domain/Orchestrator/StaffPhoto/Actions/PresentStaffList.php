<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Settings\Actions\ListImageUrls;
use Domain\Settings\Data\ImageIdData;
use Domain\Settings\Data\ImageIdsData;
use Domain\Team\Actions\ListStaff;
use Domain\Team\Data\StaffData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/** Panel team list with barber photo URLs (one ListImageUrls call for the whole list). */
final class PresentStaffList
{
    public function __construct(
        private readonly ListStaff $listStaff,
        private readonly ListImageUrls $listImageUrls,
    ) {}

    /** @return DataCollection<int, StaffData> */
    public function handle(): DataCollection
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role === UserRole::Owner) {
            $staff = $this->listStaff->handle();
        } elseif ($user->role === UserRole::Barber) {
            $staff = $this->listStaff->handle($user->id);
        } else {
            throw new OwnerRequiredException;
        }

        return $this->withPhotoUrls($staff);
    }

    /**
     * @param  DataCollection<int, StaffData>  $staff
     * @return DataCollection<int, StaffData>
     */
    private function withPhotoUrls(DataCollection $staff): DataCollection
    {
        $urls = $this->urls($staff);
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
            );
        }

        return StaffData::collect($presented, DataCollection::class);
    }

    /**
     * @param  DataCollection<int, StaffData>  $staff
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
