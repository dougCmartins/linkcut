<?php

declare(strict_types=1);

namespace Domain\Orchestrator\StaffPhoto\Actions;

use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\StaffPhoto\Data\UpdateStaffPhotoData;
use Domain\Settings\Actions\EnsureImagesExist;
use Domain\Settings\Actions\ListImageUrls;
use Domain\Settings\Data\ImageIdData;
use Domain\Settings\Data\ImageIdsData;
use Domain\Team\Actions\SetStaffAvatarImage;
use Domain\Team\Actions\ShowStaff;
use Domain\Team\Data\StaffData;
use Domain\Team\Data\StaffIdData;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/** Owner sets or clears a barber photo (image id from Settings upload). */
final class UpdateStaffPhoto
{
    public function __construct(
        private readonly EnsureImagesExist $ensureImages,
        private readonly SetStaffAvatarImage $setAvatar,
        private readonly ShowStaff $showStaff,
        private readonly ListImageUrls $listImageUrls,
    ) {}

    public function handle(UpdateStaffPhotoData $data): StaffData
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        if ($data->image_id !== null) {
            $this->ensureImages->handle(new ImageIdsData(
                ids: new DataCollection(ImageIdData::class, [new ImageIdData(id: $data->image_id)]),
            ));
        }

        $staffId = new StaffIdData(id: $data->id);
        $this->setAvatar->handle($staffId, $data->image_id);

        return $this->withPhotoUrl($this->showStaff->handle($staffId));
    }

    private function withPhotoUrl(StaffData $staff): StaffData
    {
        $url = null;
        if ($staff->avatar_image_id !== null) {
            $images = $this->listImageUrls->handle(new ImageIdsData(
                ids: new DataCollection(ImageIdData::class, [new ImageIdData(id: $staff->avatar_image_id)]),
            ));
            $url = $images->first()?->url;
        }

        return new StaffData(
            id: $staff->id,
            tenant_id: $staff->tenant_id,
            user_id: $staff->user_id,
            name: $staff->name,
            avatar: $url,
            avatar_image_id: $staff->avatar_image_id,
            active: $staff->active,
            pending_invite: $staff->pending_invite,
            permissions: $staff->permissions,
        );
    }
}
