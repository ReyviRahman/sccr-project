<?php

namespace App\Filament\Admin\Resources\MenuItems\Tables;

use App\Filament\Admin\Resources\MenuItems\MenuItemResource;
use App\Models\MenuItem;
use App\Services\TableExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Enums\Size;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('Image')
                    ->size(60)
                    ->rounded()
                    ->toggleable(),

                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('price')
                    ->label('Price')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(),

                IconColumn::make('is_available')
                    ->boolean()
                    ->label('Available')
                    ->toggleable(),

                TextColumn::make('sort_order')
                    ->label('Sort Order')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('deleted_at')
                    ->label('Status')
                    ->badge()
                    ->color(fn (MenuItem $record): string => $record->trashed() ? 'danger' : 'success')
                    ->state(fn (MenuItem $record): string => $record->trashed() ? 'Deleted' : 'Active')
                    ->sortable()
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => ! $record->trashed()),
                DeleteAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => ! $record->trashed()),
                RestoreAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => $record->trashed()),
                ForceDeleteAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => $record->trashed()),
            ])
            ->filters([])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]))
            ->headerActions([
                //
            ])
            ->toolbarActions([
                ActionGroup::make([
                    Action::make('exportExcel')
                        ->label('Export Excel')
                        ->icon('heroicon-m-document-arrow-down')
                        ->action(function ($livewire) {
                            $records = $livewire->getTable()->getRecords();
                            $visibleColumns = $livewire->getTable()->getVisibleColumns();

                            return TableExportService::downloadExcel(
                                $records,
                                $visibleColumns,
                                'menu-items-'.now()->format('Y-m-d_H-i-s').'.xlsx'
                            );
                        }),

                    Action::make('exportCsv')
                        ->label('Export CSV')
                        ->icon('heroicon-m-document-text')
                        ->action(function ($livewire) {
                            $records = $livewire->getTable()->getRecords();
                            $visibleColumns = $livewire->getTable()->getVisibleColumns();

                            return TableExportService::downloadCsv(
                                $records,
                                $visibleColumns,
                                'menu-items-'.now()->format('Y-m-d_H-i-s').'.csv'
                            );
                        }),

                    Action::make('exportPdf')
                        ->label('Export PDF')
                        ->icon('heroicon-m-document')
                        ->action(function ($livewire) {
                            $records = $livewire->getTable()->getRecords();
                            $visibleColumns = collect($livewire->getTable()->getVisibleColumns())
                                ->map(fn ($column) => [
                                    'name' => $column->getName(),
                                    'label' => $column->getLabel(),
                                ])
                                ->values()
                                ->toArray();

                            $data = [];
                            foreach ($records as $record) {
                                $row = [];
                                foreach ($visibleColumns as $column) {
                                    $value = $record->{$column['name']};
                                    if (is_array($value)) {
                                        $value = implode(', ', $value);
                                    }
                                    $row[$column['name']] = $value;
                                }
                                $data[] = $row;
                            }

                            $pdf = Pdf::loadView('exports.menu-items.pdf', [
                                'title' => 'Menu Items',
                                'columns' => $visibleColumns,
                                'records' => $data,
                            ])
                                ->setPaper('a4', 'landscape');

                            return response()->streamDownload(
                                fn () => print ($pdf->output()),
                                'menu-items-'.now()->format('Y-m-d_H-i-s').'.pdf'
                            );
                        }),
                ])
                    ->label('Export')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->button()
                    ->color('gray'),

                CreateAction::make()
                    ->label('')
                    ->icon('heroicon-m-plus-circle')
                    ->url(fn (): string => MenuItemResource::getUrl('create')),

                BulkActionGroup::make([
                    BulkAction::make('exportSelectedExcel')
                        ->label('Export Selected Excel')
                        ->icon('heroicon-m-document-arrow-down')
                        ->action(function ($records, Table $table) {
                            $visibleColumns = $table->getVisibleColumns();

                            return TableExportService::downloadExcel(
                                $records,
                                $visibleColumns,
                                'menu-items-selected-'.now()->format('Y-m-d_H-i-s').'.xlsx'
                            );
                        }),

                    BulkAction::make('exportSelectedCsv')
                        ->label('Export Selected CSV')
                        ->icon('heroicon-m-document-text')
                        ->action(function ($records, Table $table) {
                            $visibleColumns = $table->getVisibleColumns();

                            return TableExportService::downloadCsv(
                                $records,
                                $visibleColumns,
                                'menu-items-selected-'.now()->format('Y-m-d_H-i-s').'.csv'
                            );
                        }),

                    BulkAction::make('exportSelectedPdf')
                        ->label('Export Selected PDF')
                        ->icon('heroicon-m-document')
                        ->action(function ($records, Table $table) {
                            $visibleColumns = collect($table->getVisibleColumns())
                                ->map(fn ($column) => [
                                    'name' => $column->getName(),
                                    'label' => $column->getLabel(),
                                ])
                                ->values()
                                ->toArray();

                            $data = [];
                            foreach ($records as $record) {
                                $row = [];
                                foreach ($visibleColumns as $column) {
                                    $value = $record->{$column['name']};
                                    if (is_array($value)) {
                                        $value = implode(', ', $value);
                                    }
                                    $row[$column['name']] = $value;
                                }
                                $data[] = $row;
                            }

                            $pdf = Pdf::loadView('exports.menu-items.pdf', [
                                'title' => 'Menu Items (Selected)',
                                'columns' => $visibleColumns,
                                'records' => $data,
                            ])
                                ->setPaper('a4', 'landscape');

                            return response()->streamDownload(
                                fn () => print ($pdf->output()),
                                'menu-items-selected-'.now()->format('Y-m-d_H-i-s').'.pdf'
                            );
                        }),

                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ])
                    ->label('Bulk Actions')
                    ->button(),
            ])
            ->columnManagerTriggerAction(
                fn (Action $action) => $action
                    ->button()
                    ->label('Columns')
                    ->icon('heroicon-m-adjustments-horizontal')
                    ->size(Size::Medium)
            )
            ->deferColumnManager(false);
    }
}
