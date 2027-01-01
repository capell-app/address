<?php

declare(strict_types=1);

namespace Capell\Address\Manifest;

use Capell\Core\Contracts\Extensions\RegistersExtensionContentWidget;

final class ContactDetailsWidgetContribution implements RegistersExtensionContentWidget
{
    public static function compatibleCapellApiVersion(): string
    {
        return '^1.0';
    }
}
