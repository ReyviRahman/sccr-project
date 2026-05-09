<?php

namespace App\Filament\Admin\Resources\MenuItems\Tables;

use App\Models\MenuItem;
use App\Services\CrudWorkFlowService;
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
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Enums\Size;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ViewColumn::make('no')
                    ->label('No')
                    ->view('filament.tables.columns.row-number')
                    ->state(fn ($record, $livewire) => $livewire->getTable()->getRecords()->search(fn ($item) => $item->is($record)) + 1)
                    ->width('50px'),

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

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (MenuItem $record): string => match ($record->status) {
                        'draft' => 'warning',
                        'saved' => 'success',
                        'deleted' => 'danger',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('creator.name')
                    ->label('Created By')
                    ->sortable()
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => CrudWorkFlowService::canEdit($record)),
                Action::make('saveDraft')
                    ->label(false)
                    ->icon('heroicon-m-document')
                    ->color('warning')
                    ->visible(fn (MenuItem $record): bool => CrudWorkFlowService::canSaveDraft($record))
                    ->fillForm(fn (MenuItem $record): array => $record->toArray())
                    ->schema([
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->step(1000),
                        FileUpload::make('image')
                            ->image()
                            ->directory('menu-items')
                            ->visibility('public')
                            ->nullable(),
                        Toggle::make('is_available')
                            ->default(true)
                            ->label('Available'),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('notes')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('Optional notes...'),
                    ])
                    ->action(function (array $data, MenuItem $record) {
                        $data = CrudWorkFlowService::draft($data);
                        $record->update($data);
                    }),
                DeleteAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => CrudWorkFlowService::canEdit($record))
                    ->action(function (MenuItem $record) {
                        CrudWorkFlowService::delete($record);
                    }),
                RestoreAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => $record->trashed())
                    ->action(function (MenuItem $record) {
                        CrudWorkFlowService::restore($record);
                    }),
                ForceDeleteAction::make()
                    ->label(false)
                    ->visible(fn (MenuItem $record): bool => $record->trashed()),
                Action::make('duplicate')
                    ->label(false)
                    ->icon('heroicon-o-document-duplicate')
                    ->visible(fn (MenuItem $record): bool => CrudWorkFlowService::canDuplicate($record))
                    ->fillForm(fn (MenuItem $record): array => CrudWorkFlowService::duplicate($record))
                    ->schema([
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->step(1000),
                        FileUpload::make('image')
                            ->image()
                            ->directory('menu-items')
                            ->visibility('public')
                            ->nullable(),
                        Toggle::make('is_available')
                            ->default(true)
                            ->label('Available'),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('notes')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('Optional notes...'),
                    ])
                    ->action(function (array $data) {
                        $data = CrudWorkFlowService::save($data);
                        MenuItem::create($data);
                    }),
            ])
            ->filters([])
            ->modifyQueryUsing(function (Builder $query) {
                return $query
                    ->withoutGlobalScopes([SoftDeletingScope::class])
                    ->where(function ($q) {
                        $q->saved()->orWhereNotNull('deleted_at');
                    });
            })
            ->headerActions([
                Action::make('saveDraft')
                    ->label('Save Draft')
                    ->icon('heroicon-m-document')
                    ->color('warning')
                    ->visible(fn (): bool => true)
                    ->schema([
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->step(1000),
                        FileUpload::make('image')
                            ->image()
                            ->directory('menu-items')
                            ->visibility('public')
                            ->nullable(),
                        Toggle::make('is_available')
                            ->default(true)
                            ->label('Available'),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Textarea::make('notes')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('Optional notes...'),
                    ])
                    ->action(function (array $data) {
                        $data = CrudWorkFlowService::draft($data);
                        MenuItem::create($data);
                    }),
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
                ])
                    ->label('Bulk Actions')
                    ->button(),

                CreateAction::make()
                    ->label('')
                    ->icon('heroicon-m-plus-circle')
                    ->createAnother(false),
            ])
            ->columnManagerTriggerAction(
                fn (Action $action) => $action
                    ->button()
                    ->label('Columns')
                    ->icon('heroicon-m-adjustments-horizontal')
                    ->size(Size::Medium)
            )
            ->deferColumnManager(false)
            ->paginated([10, 25, 50, 100, 'all']);
    }
}
