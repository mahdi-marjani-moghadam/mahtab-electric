<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\User;
use App\Support\ImageOptimizer;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    public function test_it_resizes_and_optimizes_jpeg_to_fit_dimensions(): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('optimizer-jpeg-', true).'.jpg';
        $this->createTestJpeg($path, 1600, 1200);
        $originalSize = filesize($path);

        $this->assertTrue(ImageOptimizer::optimize($path, 800, 800));

        $info = getimagesize($path);

        $this->assertSame(800, $info[0]);
        $this->assertSame(600, $info[1]);
        $this->assertLessThan($originalSize, filesize($path));

        @unlink($path);
    }

    public function test_it_preserves_transparency_when_resizing_png(): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('optimizer-png-', true).'.png';
        $image = imagecreatetruecolor(1600, 800);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        for ($i = 1; $i <= 200; $i++) {
            $color = imagecolorallocatealpha($image, ($i * 53) % 256, ($i * 97) % 256, ($i * 193) % 256, 0);
            $x = 120 + (($i * 317) % 1300);
            $y = 100 + (($i * 211) % 600);
            imagefilledellipse($image, $x, $y, 120, 100, $color);
        }

        imagepng($image, $path);

        $this->assertTrue(ImageOptimizer::optimize($path, 800, 800));

        $info = getimagesize($path);
        $optimized = imagecreatefrompng($path);
        $corner = imagecolorsforindex($optimized, imagecolorat($optimized, 0, 0));

        $this->assertSame(800, $info[0]);
        $this->assertSame(400, $info[1]);
        $this->assertGreaterThanOrEqual(120, $corner['alpha']);

        @unlink($path);
    }

    public function test_rich_editor_image_attachments_are_resized_and_optimized(): void
    {
        Storage::fake('tmp-for-tests');
        Storage::fake('wp_uploads');
        $this->actingAs(User::factory()->create());

        $source = sys_get_temp_dir().'/'.uniqid('optimizer-rich-', true).'.jpg';
        $this->createTestJpeg($source, 1600, 1200);
        Storage::disk('tmp-for-tests')->put('livewire-tmp/rich-editor.jpg', file_get_contents($source));
        @unlink($source);

        $file = TemporaryUploadedFile::createFromLivewire('rich-editor.jpg');
        $schema = Livewire::test(CreateProduct::class)->instance()->getSchema('form');
        $component = collect($schema->getFlatFields())->first(fn ($field): bool => $field->getName() === 'body');
        $method = new ReflectionMethod($component, 'saveUploadedFileAttachment');
        $path = $method->invoke($component, $file);

        $this->assertIsString($path);
        $info = getimagesize(Storage::disk('wp_uploads')->path($path));

        $this->assertSame([1200, 900], [$info[0], $info[1]]);
    }

    private function createTestJpeg(string $path, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);

        for ($i = 0; $i < 400; $i++) {
            $color = imagecolorallocate($image, ($i * 53) % 256, ($i * 97) % 256, ($i * 193) % 256);
            imagefilledellipse($image, ($i * 317) % $width, ($i * 211) % $height, 90 + ($i % 120), 80 + ($i % 100), $color);
        }

        imagejpeg($image, $path, 95);
    }
}
