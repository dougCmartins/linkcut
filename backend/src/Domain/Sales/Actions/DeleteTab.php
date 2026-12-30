<?php

declare(strict_types=1);

namespace Domain\Sales\Actions;

use Domain\Sales\Enums\TabStatus;
use Domain\Sales\Exceptions\TabClosedException;
use Domain\Sales\Exceptions\TabNotFoundException;
use Domain\Sales\Models\Tab;

/** Deletes an open tab; its items and payments go with it (cascade of the foreign keys). */
final class DeleteTab
{
    public function handle(int $tabId): void
    {
        $tab = Tab::query()->find($tabId) ?? throw new TabNotFoundException;
        if ($tab->status === TabStatus::Closed) {
            throw new TabClosedException;
        }

        $tab->delete();
    }
}
