<?php

declare(strict_types=1);

namespace Capell\Address\Widget;

use Capell\Admin\Contracts\Widgets\FilamentWidget;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/** Layout Builder block that prints the address chosen in the settings of the page's own site. */
final class ContactDetailsWidget implements FilamentWidget
{
    public const string KEY = 'capell-app.contact-details';

    public static function getWidgetName(): string
    {
        return self::KEY;
    }

    public static function make(): Block
    {
        return Block::make(self::getWidgetName())
            ->label(__('capell-address::widget.label'))
            ->schema([
                TextInput::make('heading')
                    ->label(__('capell-address::widget.heading'))
                    ->helperText(__('capell-address::widget.heading_help'))
                    ->maxLength(120),
                Toggle::make('show_phone')
                    ->label(__('capell-address::widget.show_phone'))
                    ->default(true),
                Toggle::make('show_email')
                    ->label(__('capell-address::widget.show_email'))
                    ->default(true),
            ]);
    }
}
