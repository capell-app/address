<?php

declare(strict_types=1);

namespace Capell\Address\Widget;

use Spatie\LaravelData\Data;

final class ContactDetailsWidgetInputData extends Data
{
    public function __construct(
        public ?string $heading = null,
        public bool $show_phone = true,
        public bool $show_email = true,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:120'],
            'show_phone' => ['boolean'],
            'show_email' => ['boolean'],
        ];
    }
}
