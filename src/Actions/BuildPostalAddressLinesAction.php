<?php

declare(strict_types=1);

namespace Capell\Address\Actions;

use Capell\Address\Models\Address;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * The lines of an address in the order its country writes them.
 *
 * @method static list<string> run(Address $address)
 */
final class BuildPostalAddressLinesAction
{
    use AsFake;
    use AsObject;

    /** Countries that write the postcode before the town. */
    private const array POSTCODE_FIRST = [
        'AT', 'BE', 'BG', 'CH', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IS', 'IT', 'LI', 'LU', 'NL', 'NO', 'PL', 'PT', 'RO', 'RS', 'SE', 'SI', 'SK', 'TR',
    ];

    /** Countries that write town, state and postcode on one line. */
    private const array ONE_LINE = ['AU', 'CA', 'US'];

    /** @return list<string> */
    public function handle(Address $address): array
    {
        $city = trim((string) $address->city);
        $state = trim((string) $address->state);
        $postcode = trim((string) $address->postal_code);
        $code = strtoupper((string) $address->country?->iso2);

        $town = match (true) {
            in_array($code, self::POSTCODE_FIRST, true) => [trim($postcode . ' ' . $city), $state],
            in_array($code, self::ONE_LINE, true) => [implode(', ', array_filter([$city, trim($state . ' ' . $postcode)], static fn (string $part): bool => $part !== ''))],
            default => [$city, $state, $postcode],
        };

        return array_values(array_filter(
            [trim((string) $address->line1), trim((string) $address->line2), ...$town, trim((string) $address->country?->name)],
            static fn (string $line): bool => $line !== '',
        ));
    }
}
