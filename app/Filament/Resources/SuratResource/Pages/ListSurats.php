<?php

namespace App\Filament\Resources\SuratResource\Pages;

use App\Filament\Resources\SuratResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSurats extends ListRecords
{
    
    protected static string $resource = SuratResource::class;

     protected function getHeaderActions(): array
    {
        // kalau role user = 1 → jangan tampilkan tombol Create
        if (auth()->check() && auth()->user()->role === 1) {
            return [];
        }

        return [
            Actions\CreateAction::make(),
        ];
    }
}
