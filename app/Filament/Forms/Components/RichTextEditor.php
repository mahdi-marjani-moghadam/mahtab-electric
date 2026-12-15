<?php

namespace App\Filament\Forms\Components;

use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ReadMoreBlock;
use App\Filament\Plugins\FullWidthImagePlugin;
use Awcodes\RicherEditor\Plugins\EmbedPlugin;
use Awcodes\RicherEditor\Plugins\EmojiPlugin;
use Awcodes\RicherEditor\Plugins\SourceCodePlugin;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Rohama\RichEditorEssentials\Filament\Plugins\LinkPlugin;
use Rohama\RichEditorEssentials\Filament\Plugins\TextDirectionPlugin;
use Rohama\RichEditorEssentials\Filament\Plugins\VideoPlugin;

class RichTextEditor extends RichEditor
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->fileAttachmentsDisk('wp_uploads')
            ->fileAttachmentsDirectory(fn (): string => now()->format('Y/m'))
            ->fileAttachmentsVisibility('public')
            ->resizableImages()
            ->customBlocks([ReadMoreBlock::class])
            ->plugins([
                FullWidthImagePlugin::make(),
                EmbedPlugin::make(),
                EmojiPlugin::make(),
                SourceCodePlugin::make(),
                VideoPlugin::make(),
                TextDirectionPlugin::make(),
                LinkPlugin::make(),
            ])
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'highlight', 'textColor'],
                [ToolbarButtonGroup::make('Paragraph', ['paragraph', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'])],
                [ToolbarButtonGroup::make('Direction', ['rtl', 'ltr'])],
                [ToolbarButtonGroup::make('Alignment', ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'])],
                ['blockquote', 'codeBlock', 'bulletList', 'orderedList', 'details', 'horizontalRule'],
                ['table', 'attachFiles', 'imageFullWidth', 'embed', 'video', 'grid', 'gridDelete', 'customBlocks'],
                ['redo', 'undo'],
                ['fullscreen', 'sourceCode'],
            ]);
    }
}
