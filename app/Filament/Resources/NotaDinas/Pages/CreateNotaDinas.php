<?php

namespace App\Filament\Resources\NotaDinas\Pages;

use App\Filament\Resources\NotaDinas\NotaDinasResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNotaDinas extends CreateRecord
{
    protected static string $resource = NotaDinasResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
