<?php

namespace App\Filament\Admin\Resources\MenuItems\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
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
            ]);
    }
}
