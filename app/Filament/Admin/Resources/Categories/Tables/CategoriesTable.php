<?php

namespace App\Filament\Admin\Resources\Categories\Tables;

use App\Filament\Admin\Resources\Categories\CategoryResource;
use App\Services\TableExportService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Support\Enums\Size;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('sort_order')
                    ->label('Sort Order')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('menu_items_count')
                    ->label('Menu Items')
                    ->counts('menuItems')
                    ->toggleable(),
            ])
            ->paginated([5, 10, 50, 100, 'all'])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])

            // Kosongkan / jangan pakai headerActions untuk tombol atas
            ->headerActions([
                //
            ])

            // Taruh New Category, Export, dan Bulk Actions di toolbar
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
                                'categories-' . now()->format('Y-m-d_H-i-s') . '.xlsx'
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
                                'categories-' . now()->format('Y-m-d_H-i-s') . '.csv'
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

                            $pdf = Pdf::loadView('exports.categories.pdf', [
                                'title' => 'Categories',
                                'columns' => $visibleColumns,
                                'records' => $data,
                            ])
                            ->setPaper('a4', 'landscape');

                            return response()->streamDownload(
                                fn () => print($pdf->output()),
                                'categories-' . now()->format('Y-m-d_H-i-s') . '.pdf'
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
                    ->url(fn (): string => CategoryResource::getUrl('create')),

                BulkActionGroup::make([
                    BulkAction::make('exportSelectedExcel')
                        ->label('Export Selected Excel')
                        ->icon('heroicon-m-document-arrow-down')
                        ->action(function ($records, Table $table) {
                            $visibleColumns = $table->getVisibleColumns();

                            return TableExportService::downloadExcel(
                                $records,
                                $visibleColumns,
                                'categories-selected-' . now()->format('Y-m-d_H-i-s') . '.xlsx'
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
                                'categories-selected-' . now()->format('Y-m-d_H-i-s') . '.csv'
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

                            $pdf = Pdf::loadView('exports.categories.pdf', [
                                'title' => 'Categories (Selected)',
                                'columns' => $visibleColumns,
                                'records' => $data,
                            ])
                                ->setPaper('a4', 'landscape');

                            return response()->streamDownload(
                                fn () => print($pdf->output()),
                                'categories-selected-' . now()->format('Y-m-d_H-i-s') . '.pdf'
                            );
                        }),

                    DeleteBulkAction::make(),
                ])
                    ->label('Bulk Actions')
                    ->button(),
            ])

            // Ini tombol ColVis / Columns bawaan Filament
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