<?php

declare(strict_types=1);

namespace Capell\Address\Actions;

use Capell\Address\Models\Address;
use Capell\Address\Support\AddressSiteScope;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Finds addresses by their words. They are stored encrypted, so they are read and compared here, not in the database.
 *
 * @method static list<int> run(string $search)
 */
final class FindAddressIdsAction
{
    use AsFake;
    use AsObject;

    /** @return list<int> */
    public function handle(string $search): array
    {
        $needle = mb_strtolower(trim($search));

        if ($needle === '') {
            return [];
        }

        $ids = [];

        AddressSiteScope::applyForCurrentActor(Address::query())
            ->withTrashed()
            ->select(['id', 'name', 'line1', 'line2', 'city', 'state', 'postal_code', 'country_id'])
            ->with('country:id,name')
            ->lazyById(200)
            ->each(static function (Address $address) use ($needle, &$ids): void {
                if (str_contains(mb_strtolower($address->name . ' ' . $address->full_address), $needle)) {
                    $ids[] = $address->id;
                }
            });

        return $ids;
    }
}
