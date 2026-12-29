<?php

declare(strict_types=1);

namespace Domain\Catalog\Actions;

use Domain\Catalog\Data\ProductData;
use Domain\Catalog\Data\ProductIdData;
use Domain\Catalog\Exceptions\ProductNotFoundException;
use Domain\Catalog\Models\Product;
use Domain\Catalog\Support\ProductMapper;

/** One active product of the current barbershop, with its price of now. An inactive one is not found. */
final class ShowActiveProduct
{
    public function handle(ProductIdData $data): ProductData
    {
        $product = Product::query()->where('is_active', true)->find($data->id) ?? throw new ProductNotFoundException;

        return ProductMapper::toData($product);
    }
}
