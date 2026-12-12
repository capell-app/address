<?php

declare(strict_types=1);

use Capell\Address\Filament\Clusters\AddressCluster;
use Capell\Address\Filament\Resources\Addresses\AddressResource;
use Capell\Address\Filament\Resources\Countries\CountryResource;
use Capell\Admin\Enums\NavigationGroupEnum;

it('shows addresses as one Settings sidebar item with its two screens inside the cluster', function (): void {
    expect(AddressCluster::getNavigationGroup())->toBe(NavigationGroupEnum::Settings)
        ->and(AddressCluster::getNavigationLabel())->toBe('Addresses')
        ->and(AddressResource::getCluster())->toBe(AddressCluster::class)
        ->and(CountryResource::getCluster())->toBe(AddressCluster::class)
        ->and(AddressResource::getNavigationGroup())->toBeNull()
        ->and(CountryResource::getNavigationGroup())->toBeNull();
});

it('keeps the clustered address screens at their existing admin addresses', function (): void {
    // The cluster adds its own slug in front, so screen slugs leave the package prefix out.
    expect(AddressCluster::getSlug() . '/' . AddressResource::getSlug())->toBe('address/addresses')
        ->and(AddressCluster::getSlug() . '/' . CountryResource::getSlug())->toBe('address/countries');
});

it('names the address list so the breadcrumb does not read "Addresses, Addresses"', function (): void {
    expect(AddressResource::getNavigationLabel())->toBe('All addresses')
        ->and(AddressResource::getPluralModelLabel())->not->toBe(AddressCluster::getClusterBreadcrumb())
        // Catches: Filament title-casing the heading to "All Addresses".
        ->and(AddressResource::getTitleCasePluralModelLabel())->toBe('All addresses');
});
