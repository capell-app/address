<?php

declare(strict_types=1);

use Capell\Address\Bridges\LayoutBuilder\ContactDetailsPayloadResolver;
use Capell\Address\Models\Address;
use Capell\Address\Models\Country;
use Capell\Address\Widget\ContactDetailsWidget;
use Capell\Core\Events\FrontendSurrogateKeysInvalidated;
use Capell\Core\Models\Site;
use Capell\Frontend\Data\FrontendRenderContextData;
use Capell\LayoutBuilder\Actions\WidgetExtensions\BuildPublicWidgetPayloadsAction;
use Capell\LayoutBuilder\Actions\WidgetExtensions\RenderPublicWidgetExtensionAction;
use Capell\LayoutBuilder\Support\WidgetExtensions\WidgetExtensionRegistry;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/** @param array<string, mixed> $settings */
function contactDetailsHtml(?Site $site, array $settings = []): string
{
    $block = [
        'type' => ContactDetailsWidget::KEY,
        'data' => ['heading' => 'Visit us', ...$settings, '__capell' => ['instance_id' => 'opaque-block', 'state_version' => 1]],
    ];
    $payloads = resolve(BuildPublicWidgetPayloadsAction::class)->buildForSources(
        [$block],
        new FrontendRenderContextData(page: null, site: $site, language: null, layout: null, theme: null),
    );
    DB::enableQueryLog();
    DB::flushQueryLog();
    $html = resolve(RenderPublicWidgetExtensionAction::class)->render($block, $payloads);

    expect(DB::getQueryLog())->toBe([]);

    return $html;
}

/** @return list<string> */
function contactDetailsLines(string $html): array
{
    $paragraph = HTMLDocument::createFromString('<!doctype html><body>' . $html . '</body>', LIBXML_NOERROR)->querySelector('address p');

    return array_values(array_filter(array_map(trim(...), explode("\n", (string) $paragraph?->textContent)), static fn (string $line): bool => $line !== ''));
}

/**
 * @param  array<string, mixed>  $address
 * @param  array<string, mixed>  $meta
 */
function siteWithAddress(array $address, array $meta = []): Site
{
    return Site::factory()->create(['meta' => ['address_id' => Address::factory()->create(['line2' => null, ...$address])->getKey(), ...$meta]]);
}

it('gives Layout Builder the Contact details block', function (): void {
    expect(resolve(WidgetExtensionRegistry::class)->definition(ContactDetailsWidget::KEY)?->batchPayloadResolver)
        ->toBe(ContactDetailsPayloadResolver::class);
});

it('prints the address, phone number and email address of the site the page belongs to', function (): void {
    siteWithAddress(['line1' => 'The address of another site']);
    $site = siteWithAddress([
        'name' => 'Internal label <x>', 'line1' => '1 Quay & Co', 'city' => 'Hull', 'state' => null, 'postal_code' => 'HU1 1AA',
        'country_id' => Country::factory()->create(['name' => 'United Kingdom', 'iso2' => 'GB']),
    ], ['phone' => '+44 (0)1482 000 000', 'email' => 'hello@example.test']);

    $html = contactDetailsHtml($site);
    $document = HTMLDocument::createFromString('<!doctype html><body>' . $html . '</body>', LIBXML_NOERROR);

    expect($document->querySelector('h2')?->textContent)->toBe('Visit us')
        ->and(contactDetailsLines($html))->toBe(['1 Quay & Co', 'Hull', 'HU1 1AA', 'United Kingdom'])
        ->and($document->querySelector('a[href="tel:+441482000000"]')?->textContent)->toBe('+44 (0)1482 000 000')
        ->and($document->querySelector('a[href="mailto:hello@example.test"]'))->not->toBeNull()
        ->and($html)->not->toContain('another site')
        ->not->toContain('Internal label')
        ->not->toContain('opaque-block')
        ->not->toContain('__capell')
        ->not->toContain('capell-app.contact-details')
        ->not->toContain('Capell\\Address')
        ->not->toContain('wire:')
        ->not->toContain('site_id');
});

it('writes the town and postcode in the order of the country', function (string $iso2, array $lines): void {
    $site = siteWithAddress([
        'line1' => 'Street 1', 'city' => 'Town', 'state' => 'ST', 'postal_code' => '12345',
        'country_id' => Country::factory()->create(['name' => 'Country', 'iso2' => $iso2]),
    ]);

    expect(contactDetailsLines(contactDetailsHtml($site)))->toBe($lines);
})->with([
    'postcode first' => ['DE', ['Street 1', '12345 Town', 'ST', 'Country']],
    'one line' => ['US', ['Street 1', 'Town, ST 12345', 'Country']],
    'line by line' => ['GB', ['Street 1', 'Town', 'ST', '12345', 'Country']],
]);

it('leaves the phone number and email address out when the block says so', function (): void {
    $site = siteWithAddress(['line1' => '1 Quay'], ['phone' => '01482 000 000', 'email' => 'hello@example.test']);

    expect(contactDetailsHtml($site, ['show_phone' => false, 'show_email' => false]))
        ->toContain('1 Quay')
        ->not->toContain('01482')
        ->not->toContain('hello@example.test');
});

it('prints nothing when there is nothing to say', function (Closure $site): void {
    expect(contactDetailsHtml($site()))->not->toContain('<h2')->not->toContain('<address');
})->with([
    'no site' => [static fn (): ?Site => null],
    'no address chosen' => [static fn (): Site => Site::factory()->create(['meta' => []])],
    'address switched off' => [static fn (): Site => siteWithAddress(['status' => false])],
    'address deleted' => [static function (): Site {
        $site = siteWithAddress([]);
        Address::query()->sole()->delete();

        return $site;
    }],
]);

it('has the stored pages of a site made again when its address comes back', function (Closure $leave, Closure $return): void {
    $site = siteWithAddress([]);
    $address = Address::query()->sole();
    $other = siteWithAddress([]);
    $leave($address);
    $keys = [];
    Event::listen(static function (FrontendSurrogateKeysInvalidated $event) use (&$keys): void {
        array_push($keys, ...$event->surrogateKeys);
    });

    $return($address);

    expect($keys)->toContain('site-' . $site->id)
        ->not->toContain('site-' . $other->id);
})->with([
    'restored' => [static fn (Address $address): ?bool => $address->delete(), static fn (Address $address): bool => $address->restore()],
    'switched on' => [static fn (Address $address): bool => $address->update(['status' => false]), static fn (Address $address): bool => $address->update(['status' => true])],
]);
