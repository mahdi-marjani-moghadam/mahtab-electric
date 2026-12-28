<?php

namespace App\Filament\Resources\Comments\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CommentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام')
                    ->required(),
                TextInput::make('email')
                    ->label('ایمیل')
                    ->email(),
                Textarea::make('body')
                    ->label('متن نظر')
                    ->required()
                    ->rows(5)
                    ->columnSpanFull(),
                Toggle::make('is_approved')
                    ->label('تأیید شده'),
            ]);
    }
}
