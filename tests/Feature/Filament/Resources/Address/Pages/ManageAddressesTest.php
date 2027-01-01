<?php

declare(strict_types=1);

use Capell\Address\Filament\Resources\Addresses\Pages\ManageAddresses;
use Capell\Address\Models\Address;
use Capell\Address\Models\Country;
use Capell\Admin\Filament\Actions\CreateAction;
use Capell\Core\Models\Site;
use Capell\Tests\Fixtures\Models\User;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Factories\Sequence;

use function Pest\Laravel\assertSoftDeleted;
use function Pest\Livewire\livewire;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(CreatesAdminUser::class)
    ->group('address');

beforeEach(function (): void {
    test()->actingAsAdmin();
});

test('can list addresses', function (): void {
    $addresses = Address::factory()->count(5)->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords($addresses->count())
        ->assertCanSeeTableRecords($addresses);
});

test('uses filter-safe empty state copy when the country filter excludes an existing address', function (): void {
    $address = Address::factory()->create();
    $excludedCountry = Country::factory()->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(1)
        ->assertCanSeeTableRecords([$address])
        ->filterTable('country_id', $excludedCountry->getKey())
        ->assertCountTableRecords(0)
        ->assertCanNotSeeTableRecords([$address])
        ->assertSee('Nothing matches your search or filters');

    expect(Address::query()->count())->toBe(1);
});

test('lists decrypted addresses without a plaintext pii search contract', function (): void {
    $addresses = Address::factory()
        ->count(3)
        ->sequence(fn (Sequence $sequence): array => ['name' => sprintf('Address(%d)', $sequence->index)])
        ->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(3)
        ->assertCanSeeTableRecords($addresses);
});

test('finds an address by its name, street or country', function (string $search): void {
    $country = Country::factory()->create(['name' => 'Iceland']);
    $wanted = Address::factory()->create(['name' => 'Harbour office', 'line1' => '1 Quay', 'country_id' => $country]);
    $other = Address::factory()->create(['name' => 'Studio', 'line1' => '9 Hill']);

    livewire(ManageAddresses::class)
        ->searchTable($search)
        ->assertCanSeeTableRecords([$wanted])
        ->assertCanNotSeeTableRecords([$other]);
})->with(['name' => 'harbour', 'street' => '1 Quay', 'country' => 'iceland']);

test('names the site beside an address, so that two copies can be told apart', function (): void {
    // Bug caught: two sites with a copy each gave two rows that read the same.
    [$first, $second] = [Address::factory()->create(['name' => 'Office']), Address::factory()->create(['name' => 'Office'])];
    Site::factory()->create(['name' => 'Harbour Hotel', 'meta' => ['address_id' => $first->getKey()]]);
    Site::factory()->create(['name' => 'Hill Hotel', 'meta' => ['address_id' => $second->getKey()]]);

    livewire(ManageAddresses::class)
        ->assertTableColumnFormattedStateSet('sites_count', 'Harbour Hotel', $first)
        ->assertTableColumnFormattedStateSet('sites_count', 'Hill Hotel', $second);
});

test('names the site that uses an address before it is deleted', function (): void {
    $used = Address::factory()->create();
    Site::factory()->create(['name' => 'Harbour Hotel', 'meta' => ['address_id' => $used->getKey()]]);
    $unused = Address::factory()->create();

    livewire(ManageAddresses::class)
        ->assertTableColumnStateSet('sites_count', 1, $used)
        ->assertTableColumnStateSet('sites_count', 0, $unused)
        ->mountAction(TestAction::make('delete')->table($used))
        ->assertMountedActionModalSee('Harbour Hotel')
        ->unmountAction()
        ->mountAction(TestAction::make('delete')->table($unused))
        ->assertMountedActionModalDontSee('Harbour Hotel');
});

test('ignores address reordering because addresses do not have an order column', function (): void {
    $addresses = Address::factory()->count(2)->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->call('reorderTable', $addresses->pluck('id')->reverse()->values()->all())
        ->assertSuccessful();
});

test('can replicate address', function (): void {
    $address = Address::factory()->create();

    $copyName = $address->name . ' (copy)';
    $copyLine1 = $address->line1 . ' (copy)';

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(1);

    $replica = $address->replicate();
    $replica->name = $copyName;
    $replica->line1 = $copyLine1;
    $replica->save();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(2);

    $storedReplica = Address::query()->whereKeyNot($address->getKey())->sole();

    expect($storedReplica)
        ->name->toBe($copyName)
        ->line1->toBe($copyLine1)
        ->city->toBe($address->city)
        ->state->toBe($address->state)
        ->postal_code->toBe($address->postal_code)
        ->country_id->toBe($address->country_id);
});

test('can create address', function (): void {
    $address = Address::factory()->make();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(0)
        ->callAction(
            CreateAction::class,
            [
                'name' => $address->name,
                'line1' => $address->line1,
                'line2' => $address->line2,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
                'country_id' => $address->country_id,
                'meta' => $address->meta,
            ],
        )
        ->assertHasNoFormErrors()
        ->assertCountTableRecords(1);

    $storedAddress = Address::query()->sole();

    expect($storedAddress)
        ->name->toBe($address->name)
        ->line1->toBe($address->line1)
        ->city->toBe($address->city)
        ->state->toBe($address->state)
        ->postal_code->toBe($address->postal_code)
        ->country_id->toBe($address->country_id);
});

test('can not create address', function (): void {
    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->callAction(
            CreateAction::class,
            data: [
                'name' => '',
                'line1' => '',
                'city' => '',
            ],
        )
        ->assertHasFormErrors([
            'name' => ['required'],
            'line1' => ['required'],
            'city' => ['required'],
        ])
        ->assertCountTableRecords(0);
});

test('saves an address that has no state or postcode', function (): void {
    livewire(ManageAddresses::class)
        ->callAction(CreateAction::class, data: [
            'name' => 'Dublin office',
            'line1' => '1 Custom House Quay',
            'city' => 'Dublin',
        ])
        ->assertHasNoFormErrors();

    expect(Address::query()->sole())
        ->name->toBe('Dublin office')
        ->state->toBeNull()
        ->postal_code->toBeNull();
});

test('can update address', function (): void {
    $address = Address::factory()->create();
    $newAddress = Address::factory()->make();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->callAction(
            TestAction::make(EditAction::class)->table($address),
            data: [
                'name' => $newAddress->name,
                'line1' => $newAddress->line1,
                'line2' => $newAddress->line2,
                'city' => $newAddress->city,
                'state' => $newAddress->state,
                'postal_code' => $newAddress->postal_code,
                'country_id' => $newAddress->country_id,
                'meta' => $newAddress->meta,
            ],
        )
        ->assertHasNoFormErrors();

    expect($address->refresh())
        ->name->toBe($newAddress->name)
        ->line1->toBe($newAddress->line1)
        ->city->toBe($newAddress->city)
        ->state->toBe($newAddress->state)
        ->postal_code->toBe($newAddress->postal_code)
        ->country_id->toBe($newAddress->country_id);
});

test('can not update address', function (): void {
    $address = Address::factory()->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->callAction(
            TestAction::make(EditAction::class)->table($address),
            data: [
                'name' => '',
                'line1' => '',
                'city' => '',
            ],
        )
        ->assertHasFormErrors([
            'name' => ['required'],
            'line1' => ['required'],
            'city' => ['required'],
        ]);
});

test('can delete address', function (): void {
    $address = Address::factory()->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(1);

    $address->delete();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(0);

    assertSoftDeleted($address, ['id' => $address->id]);
});

test('can group delete addresses', function (): void {
    $addresses = Address::factory()
        ->sequence(fn (Sequence $sequence): array => ['name' => 'test-' . $sequence->index])
        ->count(5)->create();

    livewire(ManageAddresses::class)
        ->assertSuccessful()
        ->assertCountTableRecords(5);

    $addresses->each->delete();

    foreach ($addresses as $address) {
        assertSoftDeleted($address, ['id' => $address->id]);
    }
});

test('copies an address from its row', function (): void {
    $address = Address::factory()->create();

    livewire(ManageAddresses::class)
        ->mountAction(TestAction::make('replicate')->table($address))
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $copy = Address::query()->whereKeyNot($address->getKey())->sole();

    expect($copy->line1)->toBe($address->line1)
        ->and($copy->country_id)->toBe($address->country_id);
});

test('starts a copied address without the site, stored details and people of the original', function (): void {
    $author = User::factory()->create();
    $address = Address::factory()->create(['meta' => ['latitude' => '51.5', 'longitude' => '-0.1', 'legal_hold' => true]]);
    $address->forceFill(['site_id' => Site::factory()->create()->getKey(), 'created_by' => $author->getKey(), 'updated_by' => $author->getKey()])->saveQuietly();

    livewire(ManageAddresses::class)
        ->mountAction(TestAction::make('replicate')->table($address))
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $copy = Address::query()->whereKeyNot($address->getKey())->sole();

    expect($copy->site_id)->toBeNull()
        ->and($copy->meta)->toBeNull()
        ->and($copy->created_by)->toBe(auth()->id())
        ->and($copy->updated_by)->toBe(auth()->id())
        ->and($address->refresh()->meta)->toBe(['latitude' => '51.5', 'longitude' => '-0.1', 'legal_hold' => true])
        ->and($address->created_by)->toBe($author->getKey());
});

test('does not offer copy on a deleted address', function (): void {
    $address = Address::factory()->create();
    $deleted = Address::factory()->create();
    $deleted->delete();

    livewire(ManageAddresses::class)
        ->filterTable('trashed', true)
        ->assertCanSeeTableRecords([$address, $deleted])
        ->assertActionVisible(TestAction::make('replicate')->table($address))
        ->assertActionHidden(TestAction::make('replicate')->table($deleted));
});

test('offers copy only to people who see every address', function (): void {
    config(['permission.teams' => true]);
    $registrar = resolve(PermissionRegistrar::class);
    $registrar->teams = true;
    $registrar->forgetCachedPermissions();

    try {
        $address = Address::factory()->create();
        $site = Site::factory()->create(['meta' => ['address_id' => $address->getKey()]]);
        $registrar->setPermissionsTeamId($site->getKey());
        $role = Role::findOrCreate('address-manager', 'web');

        foreach (['ViewAny', 'View', 'Create', 'Update', 'Replicate'] as $ability) {
            $role->givePermissionTo(Permission::findOrCreate($ability . ':Address', 'web'));
        }

        $person = User::factory()->create();
        $person->assignRoleForSite($site, $role);
        test()->actingAs($person);

        livewire(ManageAddresses::class)
            ->assertCanSeeTableRecords([$address])
            ->assertActionVisible(TestAction::make('edit')->table($address))
            ->assertActionHidden(TestAction::make('replicate')->table($address));
    } finally {
        auth()->logout();
        $registrar->setPermissionsTeamId(null);
        $registrar->teams = false;
        $registrar->forgetCachedPermissions();
        config(['permission.teams' => false]);
    }
});
