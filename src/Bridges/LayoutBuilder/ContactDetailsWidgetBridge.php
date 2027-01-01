<?php

declare(strict_types=1);

namespace Capell\Address\Bridges\LayoutBuilder;

use Capell\Address\Providers\AddressServiceProvider;
use Capell\Address\Widget\ContactDetailsWidget;
use Capell\Address\Widget\ContactDetailsWidgetInputData;
use Capell\Address\Widget\ContactDetailsWidgetRenderData;
use Capell\Core\Facades\CapellCore;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionDefinitionData;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistrar;
use Illuminate\Contracts\Foundation\Application;

/** Registers the Contact details block with Layout Builder when Layout Builder is available. */
final class ContactDetailsWidgetBridge
{
    public static function register(Application $app): void
    {
        if (! CapellCore::isPackageAvailable('capell-app/layout-builder')) {
            return;
        }

        $register = static function (WidgetExtensionRegistrar $registrar): void {
            $registrar->register(new WidgetExtensionDefinitionData(
                key: ContactDetailsWidget::KEY,
                packageName: AddressServiceProvider::$packageName,
                stateVersion: 1,
                filamentWidget: ContactDetailsWidget::class,
                inputData: ContactDetailsWidgetInputData::class,
                renderData: ContactDetailsWidgetRenderData::class,
                fallbackView: 'capell-address::widget.contact-details',
                components: ['blade' => 'capell-address::widget.contact-details'],
                batchPayloadResolver: ContactDetailsPayloadResolver::class,
            ));
        };

        $app->afterResolving(WidgetExtensionRegistrar::class, $register);

        if ($app->resolved(WidgetExtensionRegistrar::class)) {
            $register($app->make(WidgetExtensionRegistrar::class));
        }

        $app->make(WidgetExtensionRegistrar::class);
    }
}
