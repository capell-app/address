<?php

declare(strict_types=1);

namespace Capell\Address\Observers;

use Capell\Address\Models\Address;
use Capell\Core\Events\FrontendSurrogateKeysInvalidated;
use Illuminate\Support\Facades\DB;

class AddressObserver
{
    public function creating(Address $model): void
    {
        if (Address::query()->default()->doesntExist()) {
            $model->default = true;
        }
    }

    /**
     * Core clears the stored pages that show a changed address. A page stored while the address was deleted or
     * switched off never read it, so nothing names that page: the pages of its site are cleared.
     */
    public function updated(Address $model): void
    {
        if (! $model->wasChanged(['status', 'deleted_at'])) {
            return;
        }

        $keys = array_values($model->sites()->pluck('id')->map(static fn (mixed $id): string => 'site-' . (is_numeric($id) ? (int) $id : 0))->all());

        if ($keys !== []) {
            DB::afterCommit(static fn (): mixed => event(new FrontendSurrogateKeysInvalidated($keys)));
        }
    }
}
