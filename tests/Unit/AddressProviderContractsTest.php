<?php

declare(strict_types=1);

use Capell\Address\Actions\BuildAddressQualityHealthReportAction;
use Capell\Address\Actions\FindDuplicateAddressGroupsAction;
use Capell\Address\Actions\NormalizeAddressGeocodingAction;
use Capell\Address\Contracts\AddressGeocodingProvider;
use Capell\Address\Contracts\AddressValidationProvider;
use Capell\Address\Data\AddressGeocodingResultData;
use Capell\Address\Data\AddressQualityHealthReportData;
use Capell\Address\Data\AddressValidationResultData;
use Capell\Address\Data\DuplicateAddressGroupData;
use Capell\Address\Health\AddressHealthCheck;
use Capell\Address\Models\Address;
use Capell\Address\Models\Country;
use Capell\Address\Tests\Fixtures\FakeAvailableAddressGeocodingProvider;
use Capell\Address\Tests\Fixtures\FakeAvailableAddressValidationProvider;
use Capell\Address\Tests\Fixtures\FakeUnavailableAddressGeocodingProvider;
use Capell\Address\Tests\Fixtures\FakeUnavailableAddressValidationProvider;
use Capell\Core\Data\Diagnostics\DoctorCheckResultData;
use Capell\Core\Models\Site;
use Illuminate\Support\Facades\File;

it('defines validation and geocoding provider result contracts', function (): void {
    $validationProvider = new class implements AddressValidationProvider
    {
        public function key(): string
        {
            return 'fake-validation';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function validate(Address $address): AddressValidationResultData
        {
            return new AddressValidationResultData(
                provider: $this->key(),
                valid: $address->line1 !== null,
                confidence: 0.9,
                messages: [],
                normalized: ['line1' => $address->line1],
            );
        }
    };

    $geocodingProvider = new class implements AddressGeocodingProvider
    {
        public function key(): string
        {
            return 'fake-geocoding';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function geocode(Address $address): AddressGeocodingResultData
        {
            return new AddressGeocodingResultData(
                provider: $this->key(),
                latitude: '51.5074',
                longitude: '-0.1278',
                confidence: 0.8,
                messages: [],
            );
        }
    };

    $address = new Address(['line1' => '10 Downing Street']);

    expect($validationProvider->validate($address))
        ->toBeInstanceOf(AddressValidationResultData::class)
        ->valid->toBeTrue()
        ->and($geocodingProvider->geocode($address))
        ->toBeInstanceOf(AddressGeocodingResultData::class)
        ->latitude->toBe('51.5074');
});

it('builds address quality health reports for country and coordinate coverage', function (): void {
    $country = Country::factory()->create(['status' => true]);
    Address::factory()->create([
        'country_id' => $country->getKey(),
        'meta' => [
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
        ],
    ]);
    Address::factory()->create([
        'country_id' => null,
        'meta' => [
            'latitude' => '100',
            'longitude' => '200',
        ],
    ]);

    app()->bind('address.validation.fake', fn (): AddressValidationProvider => new class implements AddressValidationProvider
    {
        public function key(): string
        {
            return 'fake-validation';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function validate(Address $address): AddressValidationResultData
        {
            return new AddressValidationResultData($this->key(), true);
        }
    });
    app()->tag(['address.validation.fake'], AddressValidationProvider::TAG);

    app()->bind('address.geocoding.fake', fn (): AddressGeocodingProvider => new class implements AddressGeocodingProvider
    {
        public function key(): string
        {
            return 'fake-geocoding';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function geocode(Address $address): AddressGeocodingResultData
        {
            return new AddressGeocodingResultData($this->key(), '51.5074', '-0.1278');
        }
    });
    app()->tag(['address.geocoding.fake'], AddressGeocodingProvider::TAG);

    $report = BuildAddressQualityHealthReportAction::run();

    expect($report)
        ->toBeInstanceOf(AddressQualityHealthReportData::class)
        ->status->toBe('failed')
        ->checkedAddresses->toBe(2)
        ->missingCountries->toBe(1)
        ->invalidCoordinates->toBe(1)
        ->validationProviders->toBe(['fake-validation'])
        ->geocodingProviders->toBe(['fake-geocoding'])
        ->and(implode("\n", $report->issues))->toContain('missing an enabled country')->toContain('invalid latitude')
        ->and(AddressHealthCheck::report())->toBeInstanceOf(AddressQualityHealthReportData::class)
        ->and(AddressHealthCheck::passed())->toBeFalse();

    $diagnostics = AddressHealthCheck::runDiagnostics();

    expect($diagnostics)->toHaveCount(4)
        ->and($diagnostics->every(fn (DoctorCheckResultData $result): bool => $result->label !== ''))->toBeTrue()
        ->and($diagnostics->firstWhere('id', 'legacy.address.data.quality')?->passed)->toBeFalse();

    $collectionReport = BuildAddressQualityHealthReportAction::run(
        Address::query()->with('country')->get(),
    );

    expect($collectionReport)
        ->toBeInstanceOf(AddressQualityHealthReportData::class)
        ->status->toBe('failed')
        ->checkedAddresses->toBe(2)
        ->missingCountries->toBe(1)
        ->invalidCoordinates->toBe(1)
        ->and(implode("\n", $collectionReport->issues))->toMatch('/#2\b.*missing an enabled country/');
});

it('reports likely duplicate address groups without merging records', function (): void {
    $country = Country::factory()->create(['status' => true]);

    $firstAddress = Address::factory()->create([
        'country_id' => $country->getKey(),
        'line1' => '10 Downing Street',
        'line2' => 'Flat 1',
        'postal_code' => 'SW1A 2AA',
        'meta' => [
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
        ],
    ]);
    $secondAddress = Address::factory()->create([
        'country_id' => $country->getKey(),
        'line1' => ' 10 downing street ',
        'line2' => 'flat 1',
        'postal_code' => 'sw1a2aa',
        'meta' => [
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
        ],
    ]);
    Address::factory()->create([
        'country_id' => $country->getKey(),
        'line1' => '11 Downing Street',
        'line2' => 'Flat 1',
        'postal_code' => 'SW1A 2AA',
        'meta' => [
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
        ],
    ]);

    $groups = FindDuplicateAddressGroupsAction::run();

    expect($groups)->toHaveCount(1)
        ->and($groups->first())->toBeInstanceOf(DuplicateAddressGroupData::class)
        ->and($groups->first()?->count)->toBe(2)
        ->and($groups->first()?->addressIds)->toBe([
            $firstAddress->getKey(),
            $secondAddress->getKey(),
        ]);

    $report = BuildAddressQualityHealthReportAction::run();

    expect($report)
        ->status->toBe('warning')
        ->duplicateAddresses->toBe(2)
        ->duplicateGroups->toHaveCount(1)
        ->and(implode("\n", $report->issues))->toContain('duplicate');

    $duplicateCheck = AddressHealthCheck::runDiagnostics()
        ->firstWhere('id', 'legacy.duplicate.address.quality');

    expect($duplicateCheck)
        ->toBeInstanceOf(DoctorCheckResultData::class)
        ->passed->toBeFalse()
        ->message->toBe(__('capell-address::health.duplicate_addresses_failed', ['addresses' => 3, 'duplicates' => 2, 'groups' => 1]))
        ->remediation->toBe(__('capell-address::health.duplicate_addresses_remediation'));
});

it('does not count the copy each site keeps as a duplicate', function (): void {
    $place = ['country_id' => Country::factory()->create(['status' => true]), 'line1' => '1 Quay', 'line2' => null, 'postal_code' => 'HU1 1AA'];
    [$first, $second] = Site::factory()->count(2)->create()->modelKeys();
    Address::factory()->create([...$place, 'site_id' => $first]);
    Address::factory()->create([...$place, 'site_id' => $second]);

    expect(FindDuplicateAddressGroupsAction::run())->toBeEmpty();

    Address::factory()->create([...$place, 'site_id' => $second]);

    expect(FindDuplicateAddressGroupsAction::run()->sole()->count)->toBe(3);
});

it('does not report missing optional providers as health issues', function (): void {
    $country = Country::factory()->create(['status' => true]);

    Address::factory()->create([
        'country_id' => $country->getKey(),
        'meta' => [
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
        ],
    ]);

    expect(BuildAddressQualityHealthReportAction::run())
        ->status->toBe('passed')
        ->validationProviders->toBe([])
        ->geocodingProviders->toBe([])
        ->issues->toBe([]);

    expect(AddressHealthCheck::passed())->toBeTrue()
        ->and(AddressHealthCheck::runDiagnostics()->every(fn (DoctorCheckResultData $result): bool => $result->passed))->toBeTrue();
});

it('documents provider registration by reporting only available tagged provider keys', function (): void {
    $country = Country::factory()->create(['status' => true]);

    Address::factory()->create([
        'country_id' => $country->getKey(),
        'line1' => '10 Downing Street',
        'postal_code' => 'SW1A 2AA',
        'meta' => [
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
        ],
    ]);

    app()->bind(
        'address.validation.fixture.available',
        fn (): AddressValidationProvider => new FakeAvailableAddressValidationProvider,
    );
    app()->bind(
        'address.validation.fixture.unavailable',
        fn (): AddressValidationProvider => new FakeUnavailableAddressValidationProvider,
    );
    app()->tag(
        ['address.validation.fixture.available', 'address.validation.fixture.unavailable'],
        AddressValidationProvider::TAG,
    );

    app()->bind(
        'address.geocoding.fixture.available',
        fn (): AddressGeocodingProvider => new FakeAvailableAddressGeocodingProvider,
    );
    app()->bind(
        'address.geocoding.fixture.unavailable',
        fn (): AddressGeocodingProvider => new FakeUnavailableAddressGeocodingProvider,
    );
    app()->tag(
        ['address.geocoding.fixture.available', 'address.geocoding.fixture.unavailable'],
        AddressGeocodingProvider::TAG,
    );

    expect(BuildAddressQualityHealthReportAction::run())
        ->status->toBe('passed')
        ->validationProviders->toBe(['fixture-validation'])
        ->geocodingProviders->toBe(['fixture-geocoding'])
        ->issues->toBe([]);

    $providerCheck = AddressHealthCheck::runDiagnostics()
        ->firstWhere('id', 'legacy.address.validation.and.geocoding.providers');

    expect($providerCheck)
        ->toBeInstanceOf(DoctorCheckResultData::class)
        ->passed->toBeTrue()
        ->message->toBe(__('capell-address::health.providers_message', ['validation' => 1, 'geocoding' => 1]));
});

it('documents PII export and erasure responsibilities for consuming packages', function (): void {
    $documentation = File::get(__DIR__ . '/../../docs/address-api.md');

    expect($documentation)
        ->toContain('Privacy Export And Erasure Guidance')
        ->toContain('Consuming packages own the subject relationship')
        ->toContain('Treat latitude and longitude as precise location data')
        ->toContain('detach the relationship instead of deleting a shared address')
        ->toContain('Countries are reference data and should not be deleted for subject erasure');
});

it('normalizes address coordinates through an available geocoding provider', function (): void {
    app()->bind(
        'address.geocoding.fixture.available',
        fn (): AddressGeocodingProvider => new FakeAvailableAddressGeocodingProvider,
    );
    app()->tag(['address.geocoding.fixture.available'], AddressGeocodingProvider::TAG);

    $address = Address::factory()->create([
        'meta' => [],
    ]);

    $result = NormalizeAddressGeocodingAction::run($address, providerKey: 'fixture-geocoding');

    expect($result)
        ->updated->toBeTrue()
        ->provider->toBe('fixture-geocoding')
        ->latitude->toBe('51.5074')
        ->longitude->toBe('-0.1278')
        ->and($address->refresh()->meta)
        ->toMatchArray([
            'latitude' => '51.5074',
            'longitude' => '-0.1278',
            'geocoding_provider' => 'fixture-geocoding',
            'geocoding_confidence' => 0.8,
        ]);
});
