<?php

namespace App\Filament\Admin\Resources\MenuItems\Pages;

use App\Filament\Admin\Resources\MenuItems\MenuItemResource;
use Filament\Resources\Pages\ListRecords;

class ListMenuItems extends ListRecords
{
    protected static string $resource = MenuItemResource::class;

    protected string $view = 'filament.admin.resources.menu-items.pages.list-menu-items';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
