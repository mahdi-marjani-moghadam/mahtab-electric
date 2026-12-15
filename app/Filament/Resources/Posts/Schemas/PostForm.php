<?php

namespace App\Filament\Resources\Posts\Schemas;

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

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات نوشته')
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
                            ->unique(ignoreRecord: true),
                        Select::make('post_category_id')
                            ->label('دسته‌بندی')
                            ->relationship('category', 'title')
                            ->searchable()
                            ->preload(),
                        Textarea::make('excerpt')
                            ->label('خلاصه')
                            ->rows(3)
                            ->columnSpanFull(),
                        ImageUpload::make('image')
                            ->label('تصویر کاور')
                            ->disk('wp_uploads')
                            ->directory(fn (): string => now()->format('Y/m'))
                            ->visibility('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->maxImageDimensions(1200, 1200)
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
                Section::make('متن نوشته')
                    ->columnSpanFull()
                    ->schema([
                        RichTextEditor::make('body')
                            ->label('محتوا')
                            ->columnSpanFull(),
                    ]),
                Section::make('سئو')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('meta_title')->label('عنوان متا'),
                        TextInput::make('focus_keyword')->label('کلمه کلیدی اصلی'),
                        Textarea::make('meta_description')->label('توضیحات متا')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }
}
