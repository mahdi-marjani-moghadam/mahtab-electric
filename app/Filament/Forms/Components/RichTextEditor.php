<?php

namespace App\Filament\Forms\Components;

use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ReadMoreBlock;
use App\Filament\Plugins\FullWidthImagePlugin;
use App\Support\ImageOptimizer;
use Awcodes\RicherEditor\Plugins\EmbedPlugin;
use Awcodes\RicherEditor\Plugins\EmojiPlugin;
use Awcodes\RicherEditor\Plugins\SourceCodePlugin;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Rohama\RichEditorEssentials\Filament\Plugins\LinkPlugin;
use Rohama\RichEditorEssentials\Filament\Plugins\TextDirectionPlugin;
use Rohama\RichEditorEssentials\Filament\Plugins\VideoPlugin;
use Throwable;

class RichTextEditor extends RichEditor
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->fileAttachmentsDisk('wp_uploads')
            ->fileAttachmentsDirectory(fn (): string => now()->format('Y/m'))
            ->fileAttachmentsVisibility('public')
            ->saveUploadedFileAttachmentUsing(function (TemporaryUploadedFile $file): ?string {
                $disk = 'wp_uploads';
                $path = $file->store(now()->format('Y/m'), [
                    'disk' => $disk,
                    'mimetype' => $file->getMimeType(),
                ]);

                if (! is_string($path) || $path === '') {
                    return null;
                }

                rescue(fn () => Storage::disk($disk)->setVisibility($path, 'public'), report: false);

                try {
                    ImageOptimizer::optimize(Storage::disk($disk)->path($path), 1200, 1200);
                } catch (Throwable $exception) {
                    report($exception);
                }

                return $path;
            })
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
