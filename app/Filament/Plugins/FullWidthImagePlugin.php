<?php

namespace App\Filament\Plugins;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Icons\Heroicon;
use Tiptap\Core\Extension;

class FullWidthImagePlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        return [];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('imageFullWidth')
                ->label('عرض کامل (100%)')
                ->jsHandler('$getEditor()?.chain().focus().updateAttributes(\'image\', { width: \'100%\', height: null }).run()')
                ->activeJsExpression('$getEditor()?.getAttributes(\'image\')?.[\'width\'] === \'100%\'')
                ->toggle()
                ->icon(Heroicon::ArrowsRightLeft),
        ];
    }
}
