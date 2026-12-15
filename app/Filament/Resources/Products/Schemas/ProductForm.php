<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Forms\Components\ImageUpload;
use App\Filament\Forms\Components\RichTextEditor;
use App\Filament\Forms\Components\SlugInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات محصول')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان محصول')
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
                            ->unique(ignoreRecord: true),
                        Select::make('brand_id')
                            ->label('برند')
                            ->relationship('brand', 'title')
                            ->searchable()
                            ->preload(),
                        Select::make('categories')
                            ->label('دسته‌بندی‌ها')
                            ->relationship('categories', 'title')
                            ->multiple()
                            ->searchable()
                            ->preload(),
                        ImageUpload::make('image')
                            ->label('تصویر اصلی')
                            ->disk('wp_uploads')
                            ->directory(fn (): string => now()->format('Y/m'))
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->maxImageDimensions(800, 800)
                            ->columnSpanFull(),
                        TextInput::make('image_alt')
                            ->label('متن جایگزین تصویر (alt)'),
                        Toggle::make('is_published')
                            ->label('منتشر شده')
                            ->default(true),
                        DateTimePicker::make('published_at')
                            ->label('تاریخ انتشار')
                            ->default(now()),
                    ]),
                Section::make('مشخصات کوتاه')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        RichTextEditor::make('excerpt')
                            ->label('مشخصات')
                            ->columnSpanFull(),
                    ]),
                Section::make('توضیحات کامل')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        RichTextEditor::make('body')
                            ->label('توضیحات')
                            ->columnSpanFull(),
                    ]),
                Section::make('سئو')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('عنوان متا'),
                        TextInput::make('focus_keyword')
                            ->label('کلمه کلیدی اصلی'),
                        Textarea::make('meta_description')
                            ->label('توضیحات متا')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
