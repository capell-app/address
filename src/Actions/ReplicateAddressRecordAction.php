<?php

declare(strict_types=1);

namespace Capell\Address\Actions;

use Capell\Address\Models\Address;
use Capell\Address\Models\Country;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Copies an address or a country as a new record that belongs to no site and to nobody yet.
 *
 * The site decides whose privacy export and erasure an address falls under, and the stored details hold
 * its map position and legal hold. None of that is true of the copy.
 *
 * @method static Address|Country run(Address|Country $record, array<string, mixed> $data = [])
 */
final class ReplicateAddressRecordAction
{
    use AsFake;
    use AsObject;

    /** @param array<string, mixed> $data */
    public function handle(Address|Country $record, array $data = []): Address|Country
    {
        // Read again, because a list adds counts to its rows that are not columns.
        $copy = $record->newQuery()->whereKey($record->getKey())->firstOrFail()->replicate([
            'site_id',
            'meta',
            $record->getCreatedByColumn(),
            $record->getUpdatedByColumn(),
        ]);

        $copy->fill([...$data, 'default' => false])->save();

        return $copy;
    }
}
