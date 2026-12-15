<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Forms\Components\RichTextEditor;
use App\Filament\Forms\Components\SlugInput;
use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات دسته‌بندی')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان')
                            ->required()
                            ->columnSpanFull(),
                        SlugInput::make('slug')
                            ->label('نامک (URL)')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('parent_id')
                            ->label('دسته والد')
                            ->options(fn (?Category $record): array => Category::parentOptions($record))
                            ->searchable()
                            ->preload(),
                        TextInput::make('sort_order')
                            ->label('ترتیب نمایش')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),
                        Textarea::make('description')
                            ->label('توضیح کوتاه')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('محتوا')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        RichTextEditor::make('body')
                            ->label('متن کامل دسته‌بندی')
                            ->columnSpanFull(),
                    ]),
                Section::make('سئو')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('meta_title')->label('عنوان متا'),
                        Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->columnSpanFull(),
                    ]),
            ]);
    }
}
