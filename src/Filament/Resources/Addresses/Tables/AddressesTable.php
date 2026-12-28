<?php

declare(strict_types=1);

namespace Capell\Address\Filament\Resources\Addresses\Tables;

use Capell\Address\Actions\ReplicateAddressRecordAction;
use Capell\Address\Filament\Resources\Addresses\Schemas\AddressForm;
use Capell\Address\Models\Address;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class AddressesTable implements TableConfigurator
{
    #[Override]
    public static function configure(Table $table): Table
    {
        return $table
            ->emptyStateHeading(__('capell-address::table.addresses_empty'))
            ->emptyStateDescription(__('capell-address::table.addresses_empty_description'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('country'))
            ->columns(static::getTableColumns())
            ->recordActions([
                EditAction::make('edit'),
                ActionGroup::make([
                    ReplicateAction::make('replicate')
                        ->schema(fn (Schema $schema): Schema => AddressForm::configure($schema))
                        ->replicaModelAction(ReplicateAddressRecordAction::class)
                        ->hidden(fn (Address $record): bool => $record->trashed()),
                    DeleteAction::make('delete')
                        ->modalHeading(__('capell-address::address.delete_modal.heading'))
                        ->modalDescription(__('capell-address::address.delete_modal.description')),
                ])
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('country_id')
                    ->relationship('country', 'name')
                    ->label(__('capell-address::filter.country')),
                StatusFilter::make('status'),
                TrashedFilter::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make('delete')
                    ->modalHeading(__('capell-address::address.delete_bulk_modal.heading'))
                    ->modalDescription(__('capell-address::address.delete_bulk_modal.description')),
                RestoreBulkAction::make('restore'),
                ForceDeleteBulkAction::make('forceDelete')
                    ->modalHeading(__('capell-address::address.force_delete_bulk_modal.heading'))
                    ->modalDescription(__('capell-address::address.force_delete_bulk_modal.description')),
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
            TextColumn::make('address')
                ->getStateUsing(fn (Address $record): string => $record->full_address)
                ->wrap(),
            StatusIconColumn::make('status'),
            TextColumn::make('city')
                ->label(__('capell-address::table.city'))
                ->toggleable(),
            TextColumn::make('postal_code')
                ->label(__('capell-address::table.postal_code'))
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('country.name')
                ->label(__('capell-address::table.country'))
                ->sortable()
                ->toggleable(),
            DateColumn::make('created_at'),
            DateColumn::make('updated_at'),
            DateColumn::make('deleted_at'),
        ];
    }
}
