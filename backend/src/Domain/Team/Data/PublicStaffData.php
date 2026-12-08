<?php

declare(strict_types=1);

namespace Domain\Team\Data;

use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class PublicStaffData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $avatar,
        #[Hidden]
        public readonly ?int $avatar_image_id = null,
    ) {}
}
