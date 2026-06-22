<?php

namespace App\Filament\Resources\SubBidangs\Pages;

use App\Filament\Resources\SubBidangs\SubBidangResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubBidang extends EditRecord
{
    protected static string $resource = SubBidangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
