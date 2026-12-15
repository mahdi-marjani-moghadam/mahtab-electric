<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Filament\Forms\Components\SlugInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('نام برند')
                    ->required(),
                SlugInput::make('slug')
                    ->label('نامک (URL)')
                    ->required()
                    ->unique(ignoreRecord: true),
            ]);
    }
}
