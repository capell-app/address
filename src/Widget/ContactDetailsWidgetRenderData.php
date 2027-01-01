<?php

declare(strict_types=1);

namespace Capell\Address\Widget;

use Spatie\LaravelData\Data;

/** What the block prints. The name of an address is a label for editors and is never part of it. */
final class ContactDetailsWidgetRenderData extends Data
{
    /** @param list<string> $lines */
    public function __construct(
        public readonly ?string $heading = null,
        public readonly array $lines = [],
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [] && $this->phone === null && $this->email === null;
    }

    public function phoneLink(): string
    {
        // "+44 (0)20 7946 0000": the bracketed nought is only dialled from inside the country.
        $phone = str_starts_with(trim((string) $this->phone), '+') ? str_replace('(0)', '', (string) $this->phone) : (string) $this->phone;

        return 'tel:' . preg_replace('/(?!^\+)[^0-9]/', '', trim($phone));
    }
}
