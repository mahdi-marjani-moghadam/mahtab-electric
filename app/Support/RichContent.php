<?php

namespace App\Support;

use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ReadMoreBlock;
use App\Filament\Plugins\FullWidthImagePlugin;
use Awcodes\RicherEditor\Plugins\EmbedPlugin;
use Awcodes\RicherEditor\Plugins\EmojiPlugin;
use Awcodes\RicherEditor\Plugins\SourceCodePlugin;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Rohama\RichEditorEssentials\Filament\Plugins\LinkPlugin;
use Rohama\RichEditorEssentials\Filament\Plugins\TextDirectionPlugin;
use Rohama\RichEditorEssentials\Filament\Plugins\VideoPlugin;

class RichContent
{
    /**
     * @return array<int, object>
     */
    public static function plugins(): array
    {
        return [
            FullWidthImagePlugin::make(),
            EmbedPlugin::make(),
            EmojiPlugin::make(),
            SourceCodePlugin::make(),
            VideoPlugin::make(),
            TextDirectionPlugin::make(),
            LinkPlugin::make(),
        ];
    }

    public static function render(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        return RichContentRenderer::make(static::rewriteLegacyUrls($html))
            ->plugins(static::plugins())
            ->customBlocks([ReadMoreBlock::class])
            ->toHtml();
    }

    public static function rewriteLegacyUrls(string $html): string
    {
        return str_replace(
            [
                'https://mahtab-electric.com/wp-content/uploads/',
                'http://mahtab-electric.com/wp-content/uploads/',
                'https://www.mahtab-electric.com/wp-content/uploads/',
                'https://mahtab-electric.com',
                'http://mahtab-electric.com',
                'https://www.mahtab-electric.com',
            ],
            [
                '/wp-content/uploads/',
                '/wp-content/uploads/',
                '/wp-content/uploads/',
                '',
                '',
                '',
            ],
            $html,
        );
    }
}
