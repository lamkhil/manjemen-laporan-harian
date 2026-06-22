<?php

namespace App\Filament\Resources\SubBidangs\Pages;

use App\Filament\Resources\SubBidangs\SubBidangResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSubBidangs extends ListRecords
{
    protected static string $resource = SubBidangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
