<?php

namespace App\Filament\Admin\Resources\Orders\Schemas;

use App\Models\Table;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('table_id')
                    ->relationship('table', 'number')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label('Table'),
                TextInput::make('customer_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('customer_phone')
                    ->tel()
                    ->maxLength(255),
                TextInput::make('total_amount')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                Textarea::make('notes')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
