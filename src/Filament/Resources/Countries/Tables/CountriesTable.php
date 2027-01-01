<?php

declare(strict_types=1);

namespace Capell\Address\Filament\Resources\Countries\Tables;

use Capell\Address\Actions\ReplicateAddressRecordAction;
use Capell\Address\Filament\Resources\Countries\Pages\ManageCountries;
use Capell\Address\Filament\Resources\Countries\Schemas\CountryForm;
use Capell\Address\Models\Country;
use Capell\Admin\Filament\Components\Tables\Actions\EditAction;
use Capell\Admin\Filament\Components\Tables\Actions\ReplicateAction;
use Capell\Admin\Filament\Components\Tables\Columns\DateColumn;
use Capell\Admin\Filament\Components\Tables\Columns\IdentifierColumn;
use Capell\Admin\Filament\Components\Tables\Columns\NameColumn;
use Capell\Admin\Filament\Components\Tables\Columns\StatusIconColumn;
use Capell\Admin\Filament\Components\Tables\Filters\StatusFilter;
use Capell\Admin\Filament\Contracts\TableConfigurator;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Override;

class CountriesTable implements TableConfigurator
{
    #[Override]
    public static function configure(Table $table): Table
    {
        $livewire = $table->getLivewire();

        return $table
            ->emptyStateHeading(__('capell-address::table.countries_empty'))
            ->emptyStateActions($livewire instanceof ManageCountries ? [$livewire->importAction()] : [])
            ->columns(static::getTableColumns())
            ->recordActions([
                EditAction::make('edit'),
                ActionGroup::make([
                    ReplicateAction::make('replicate')
                        ->schema(fn (Schema $schema): Schema => CountryForm::configure($schema))
                        ->replicaModelAction(ReplicateAddressRecordAction::class)
                        ->hidden(fn (Country $record): bool => $record->trashed()),
                    DeleteAction::make('delete')
                        ->modalHeading(__('capell-address::country.delete_modal.heading'))
                        ->modalDescription(__('capell-address::country.delete_modal.description')),
                ])
                    ->color('gray'),
            ])
            ->filters([
                StatusFilter::make('status'),
                TrashedFilter::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make('delete')
                    ->authorizeIndividualRecords('delete')
                    ->modalHeading(__('capell-address::country.delete_bulk_modal.heading'))
                    ->modalDescription(__('capell-address::country.delete_bulk_modal.description')),
                RestoreBulkAction::make('restore')
                    ->authorizeIndividualRecords('restore'),
                ForceDeleteBulkAction::make('forceDelete')
                    ->authorizeIndividualRecords('forceDelete')
                    ->modalHeading(__('capell-address::country.force_delete_bulk_modal.heading'))
                    ->modalDescription(__('capell-address::country.force_delete_bulk_modal.description')),
            ]);
    }

    /**
     * @return array<array-key, mixed>
     */
    protected static function getTableColumns(): array
    {
        return [
            IdentifierColumn::make('id'),
            NameColumn::make('name')
                ->defaultBadge(),
            TextColumn::make('iso2')
                ->label(__('capell-address::table.iso_code'))
                ->sortable()
                ->toggleable(),
            TextColumn::make('addresses_count')
                ->label(__('capell-address::table.total_addresses'))
                ->alignCenter()
                ->numeric()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            StatusIconColumn::make('status'),
            DateColumn::make('created_at'),
            DateColumn::make('updated_at'),
            DateColumn::make('deleted_at'),
        ];
    }
}
