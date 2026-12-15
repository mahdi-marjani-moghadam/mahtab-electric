<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

class ReadMoreBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'read_more';
    }

    public static function getLabel(): string
    {
        return 'بیشتر بخوانید';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::BookOpen;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('باکس بیشتر بخوانید')
            ->schema([
                TextInput::make('text')
                    ->label('متن لینک')
                    ->required(),
                TextInput::make('url')
                    ->label('آدرس لینک')
                    ->helperText('آدرس کامل (https://...) یا مسیر داخلی مثل /وبلاگ/')
                    ->required(),
            ]);
    }

    public static function getPreviewLabel(array $config): string
    {
        return 'بیشتر بخوانید: '.($config['text'] ?? '');
    }

    public static function toPreviewHtml(array $config): string
    {
        return static::toHtml($config, []);
    }

    public static function toHtml(array $config, array $data): string
    {
        return view('filament.forms.components.rich-editor.rich-content-custom-blocks.read-more.index', [
            'text' => $config['text'] ?? '',
            'url' => static::safeUrl($config['url'] ?? ''),
        ])->render();
    }

    protected static function safeUrl(string $url): string
    {
        $url = trim($url);

        return preg_match('#^(https?://|/)#i', $url) ? $url : '#';
    }
}
