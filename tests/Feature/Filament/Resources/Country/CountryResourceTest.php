<?php

declare(strict_types=1);

use Capell\Address\Filament\Resources\Countries\CountryResource;
use Capell\Address\Filament\Resources\Countries\Pages\ManageCountries;
use Capell\Address\Models\Country;
use Capell\Tests\Fixtures\Models\User;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Filament\Actions\Testing\TestAction;

use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

uses(CreatesAdminUser::class)
    ->group('country');

test('admin can see countries', function (): void {
    test()->actingAsAdmin();

    livewire(ManageCountries::class)
        ->assertSuccessful();
});

test('cannot see countries', function (): void {
    test()->actingAsUser();

    get(CountryResource::getUrl())
        ->assertForbidden();
});

test('copies a country from its row under codes of its own', function (): void {
    test()->actingAsAdmin();
    $country = Country::factory()->create(['name' => 'Freedonia', 'iso2' => 'FD', 'iso3' => 'FDA']);

    livewire(ManageCountries::class)
        ->mountAction(TestAction::make('replicate')->table($country))
        ->callMountedAction()
        ->assertHasFormErrors(['iso2', 'iso3'])
        ->fillForm(['iso2' => 'FE', 'iso3' => 'FEA'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(Country::query()->orderBy('iso2')->pluck('name', 'iso2')->all())->toBe(['FD' => 'Freedonia', 'FE' => 'Freedonia (2)']);
});

test('starts a copied country without the stored details and people of the original', function (): void {
    test()->actingAsAdmin();
    $author = User::factory()->create();
    $country = Country::factory()->create(['iso2' => 'FD', 'iso3' => 'FDA', 'meta' => ['languages' => [1]]]);
    $country->forceFill(['created_by' => $author->getKey(), 'updated_by' => $author->getKey()])->saveQuietly();

    livewire(ManageCountries::class)
        ->mountAction(TestAction::make('replicate')->table($country))
        ->fillForm(['iso2' => 'FE', 'iso3' => 'FEA'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $copy = Country::query()->where('iso2', 'FE')->sole();

    expect($copy->meta)->toBeNull()
        ->and($copy->created_by)->toBe(auth()->id())
        ->and($copy->updated_by)->toBe(auth()->id())
        ->and($country->refresh()->created_by)->toBe($author->getKey());
});

test('does not offer copy on a deleted country', function (): void {
    test()->actingAsAdmin();
    $country = Country::factory()->create();
    $deleted = Country::factory()->create();
    $deleted->delete();

    livewire(ManageCountries::class)
        ->filterTable('trashed', true)
        ->assertCanSeeTableRecords([$country, $deleted])
        ->assertActionVisible(TestAction::make('replicate')->table($country))
        ->assertActionHidden(TestAction::make('replicate')->table($deleted));
});
