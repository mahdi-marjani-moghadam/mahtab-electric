<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record]))
            ->columns([
                ImageColumn::make('image')
                    ->label('تصویر')
                    ->disk('wp_uploads')
                    ->height(40)
                    ->square(),
                TextColumn::make('title')
                    ->label('عنوان')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('views')
                    ->label('بازدید')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('brand.title')
                    ->label('برند')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('categories.title')
                    ->label('دسته‌بندی')
                    ->badge()
                    ->separator(',')
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('is_published')
                    ->label('انتشار')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('تاریخ انتشار')
                    ->dateTime('Y/m/d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('آخرین ویرایش')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('categories')
                    ->label('دسته‌بندی')
                    ->relationship('categories', 'title')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('brand')
                    ->label('برند')
                    ->relationship('brand', 'title')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_published')
                    ->label('وضعیت انتشار'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('نمایش')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Product $record): string => content_url($record->slug), shouldOpenInNewTab: true),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
