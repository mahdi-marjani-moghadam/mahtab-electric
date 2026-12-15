<?php

namespace App\Filament\Forms\Components;

use App\Support\ImageOptimizer;
use Closure;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class ImageUpload extends FileUpload
{
    protected int|Closure|null $maxImageWidth = null;

    protected int|Closure|null $maxImageHeight = null;

    public function maxImageDimensions(int|Closure|null $width, int|Closure|null $height): static
    {
        $this->maxImageWidth = $width;
        $this->maxImageHeight = $height;

        return $this;
    }

    public function getMaxImageWidth(): ?int
    {
        return $this->evaluate($this->maxImageWidth);
    }

    public function getMaxImageHeight(): ?int
    {
        return $this->evaluate($this->maxImageHeight);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->saveUploadedFileUsing(function (ImageUpload $component, TemporaryUploadedFile $file): ?string {
            $path = $component->saveUploadedFile($file);

            if (blank($path)) {
                return null;
            }

            try {
                $disk = Storage::disk($component->getDiskName());

                if (method_exists($disk, 'path')) {
                    ImageOptimizer::optimize(
                        $disk->path($path),
                        $component->getMaxImageWidth(),
                        $component->getMaxImageHeight(),
                    );
                }
            } catch (Throwable $exception) {
                report($exception);
            }

            return $path;
        });
    }
}
