<?php

declare(strict_types=1);

namespace Capell\Address\Bridges\LayoutBuilder;

use Capell\Address\Actions\BuildPostalAddressLinesAction;
use Capell\Address\Models\Address;
use Capell\Address\Widget\ContactDetailsWidgetInputData;
use Capell\Address\Widget\ContactDetailsWidgetRenderData;
use Capell\Core\Models\Site;
use Capell\LayoutBuilder\Contracts\WidgetExtensions\WidgetExtensionBatchPayloadResolver;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadBatchData;
use Override;

final class ContactDetailsPayloadResolver implements WidgetExtensionBatchPayloadResolver
{
    #[Override]
    public function resolve(WidgetExtensionPayloadBatchData $batch): array
    {
        $site = $batch->frontendContext?->site;
        $lines = $site instanceof Site ? $this->addressLines($site) : [];
        $phone = $site instanceof Site ? $this->text($site, 'phone') : null;
        $email = $site instanceof Site ? $this->text($site, 'email') : null;
        $payloads = [];

        foreach ($batch->items as $item) {
            if (! $item->input instanceof ContactDetailsWidgetInputData) {
                continue;
            }

            $heading = trim((string) $item->input->heading);
            $payloads[$item->instanceId] = new ContactDetailsWidgetRenderData(
                heading: $heading === '' ? null : $heading,
                lines: $lines,
                phone: $item->input->show_phone ? $phone : null,
                email: $item->input->show_email ? $email : null,
            );
        }

        return $payloads;
    }

    /** @return list<string> */
    private function addressLines(Site $site): array
    {
        $addressId = data_get($site->meta, 'address_id');
        $address = is_numeric($addressId)
            ? Address::query()->enabled()->with('country')->find((int) $addressId)
            : null;

        return $address instanceof Address ? BuildPostalAddressLinesAction::run($address) : [];
    }

    private function text(Site $site, string $key): ?string
    {
        $value = data_get($site->meta, $key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
