<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Models\MenuItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات آیتم منو')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان')
                            ->required(),
                        TextInput::make('url')
                            ->label('لینک')
                            ->helperText('مثال: /لوله-پلی-آمید-برق/ یا /شیر-آبگرمکن-برقی-فوری/ یا https://example.com')
                            ->required(),
                        Select::make('parent_id')
                            ->label('منوی والد')
                            ->options(fn (?MenuItem $record): array => MenuItem::parentOptions($record))
                            ->placeholder('بدون والد (منوی اصلی)')
                            ->searchable()
                            ->disabled(fn (?MenuItem $record): bool => $record?->children()->exists() ?? false)
                            ->helperText('برای ساخت زیرمنو، این آیتم را زیر یکی از منوهای اصلی قرار دهید.'),
                        TextInput::make('sort_order')
                            ->label('ترتیب نمایش')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),
                    ]),
            ]);
    }
}
