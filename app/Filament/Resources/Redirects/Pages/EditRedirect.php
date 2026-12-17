<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRedirect extends EditRecord
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        $listUrl = $this->getResourceUrl();
        $previousPath = parse_url((string) $this->previousUrl, PHP_URL_PATH);
        $listPath = parse_url($listUrl, PHP_URL_PATH);

        if (! is_string($previousPath) || ! is_string($listPath) || rtrim($previousPath, '/') !== rtrim($listPath, '/')) {
            return $listUrl;
        }

        $query = parse_url((string) $this->previousUrl, PHP_URL_QUERY);

        return filled($query) ? $listUrl.'?'.$query : $listUrl;
    }
}
