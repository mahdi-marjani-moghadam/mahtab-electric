<?php

namespace App\Filament\Resources\PostCategories\Schemas;

use App\Filament\Forms\Components\SlugInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PostCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->label('عنوان')->required(),
                SlugInput::make('slug')->label('نامک')->required()->unique(ignoreRecord: true),
                Textarea::make('description')->label('توضیح')->rows(3)->columnSpanFull(),
            ]);
    }
}
