<?php

namespace App\Filament\Resources\Comments\Tables;

use App\Filament\Resources\Comments\CommentResource;
use App\Models\Comment;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('commentable'))
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Comment $record): string => CommentResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('نام')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('body')
                    ->label('متن نظر')
                    ->searchable()
                    ->limit(80),
                TextColumn::make('commentable.title')
                    ->label('مربوط به')
                    ->limit(40)
                    ->placeholder('—'),
                ToggleColumn::make('is_approved')
                    ->label('تأیید شده'),
                TextColumn::make('created_at')
                    ->label('تاریخ ثبت')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')
                    ->label('وضعیت تأیید'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('نمایش')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Comment $record): ?string => $record->commentable?->slug ? content_url($record->commentable->slug) : null)
                    ->visible(fn (Comment $record): bool => filled($record->commentable?->slug)),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
