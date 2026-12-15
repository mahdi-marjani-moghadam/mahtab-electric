<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Forms\Components\RichTextEditor;
use App\Filament\Forms\Components\SlugInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات صفحه')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                if (blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            })
                            ->columnSpanFull(),
                        SlugInput::make('slug')
                            ->label('نامک (URL)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText('برای صفحه اصلی مقدار home را نگه دارید.'),
                        Toggle::make('is_published')
                            ->label('منتشر شده')
                            ->default(true),
                        TextInput::make('meta_title')->label('عنوان متا'),
                        Textarea::make('meta_description')->label('توضیحات متا')->rows(3)->columnSpanFull(),
                    ]),
                Section::make('محتوا')
                    ->columnSpanFull()
                    ->schema([
                        RichTextEditor::make('body')
                            ->label('متن صفحه')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
