<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Catalog\Actions;

use Domain\Catalog\Actions\DeleteProduct;
use Domain\Catalog\Data\ProductIdData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;

/** Removes the product and drops the public cache. */
final class DeleteCatalogProduct
{
    public function __construct(
        private readonly DeleteProduct $deleteProduct,
        private readonly PublicSettingsCache $cache,
    ) {}

    public function handle(ProductIdData $data): void
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        $this->deleteProduct->handle($data);
        $this->cache->forget();
    }
}
