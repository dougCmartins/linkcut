<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Catalog\Actions;

use Domain\Catalog\Actions\ReorderProducts;
use Domain\Catalog\Data\ProductOrderData;
use Domain\Identity\Enums\UserRole;
use Domain\Identity\Models\User;
use Domain\Orchestrator\Catalog\Data\CatalogProductData;
use Domain\Settings\Support\PublicSettingsCache;
use Domain\Team\Exceptions\OwnerRequiredException;
use Illuminate\Support\Facades\Auth;
use Spatie\LaravelData\DataCollection;

/** Saves the new order and drops the public cache. */
final class ReorderCatalogProducts
{
    public function __construct(
        private readonly ReorderProducts $reorderProducts,
        private readonly PresentCatalogProducts $present,
        private readonly PublicSettingsCache $cache,
    ) {}

    /** @return DataCollection<int, CatalogProductData> */
    public function handle(ProductOrderData $data): DataCollection
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->role !== UserRole::Owner) {
            throw new OwnerRequiredException;
        }

        $products = $this->reorderProducts->handle($data);
        $this->cache->forget();

        return $this->present->handle($products);
    }
}
