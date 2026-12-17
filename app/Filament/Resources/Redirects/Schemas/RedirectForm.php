<?php

namespace App\Filament\Resources\Redirects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_path')
                    ->label('از مسیر')
                    ->placeholder('/مسیر-قدیم')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('to_path')
                    ->label('به مسیر')
                    ->placeholder('/مسیر-جدید')
                    ->required(),
                Select::make('status_code')
                    ->label('کد وضعیت')
                    ->options([301 => '301 دائمی', 302 => '302 موقت'])
                    ->default(301)
                    ->required(),
                TextInput::make('hits')
                    ->label('تعداد کلیک')
                    ->integer()
                    ->minValue(0)
                    ->default(0),
            ]);
    }
}
