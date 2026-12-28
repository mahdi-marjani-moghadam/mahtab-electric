<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->recordUrl(fn (Page $record): string => PageResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable(),
                TextColumn::make('slug')->label('نامک')->searchable(),
                TextColumn::make('views')->label('بازدید')->numeric()->sortable(),
                IconColumn::make('is_published')->label('انتشار')->boolean(),
                TextColumn::make('updated_at')->label('آخرین ویرایش')->dateTime('Y/m/d H:i'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('نمایش')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Page $record): string => $record->slug === 'home' ? route('home') : content_url($record->slug), shouldOpenInNewTab: true),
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
