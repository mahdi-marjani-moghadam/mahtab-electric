<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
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

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->recordUrl(fn (Post $record): string => PostResource::getUrl('edit', ['record' => $record]))
            ->columns([
                ImageColumn::make('image')
                    ->label('کاور')
                    ->disk('wp_uploads')
                    ->height(40)
                    ->square(),
                TextColumn::make('title')
                    ->label('عنوان')
                    ->searchable()
                    ->limit(70),
                TextColumn::make('category.title')
                    ->label('دسته')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('views')
                    ->label('بازدید')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('انتشار')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('تاریخ انتشار')
                    ->dateTime('Y/m/d')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('post_category_id')
                    ->label('دسته‌بندی')
                    ->relationship('category', 'title')
                    ->preload(),
                TernaryFilter::make('is_published')->label('وضعیت انتشار'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('نمایش')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Post $record): string => content_url($record->slug), shouldOpenInNewTab: true),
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
