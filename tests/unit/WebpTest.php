<?php namespace Winter\TinyPNG\Tests\Unit;

use Config;
use Event;
use System\Classes\ImageResizer;
use System\Tests\Bootstrap\TestCase;
use Tinify\Client;
use Tinify\Tinify;
use Winter\TinyPNG\Plugin;

class WebpTest extends TestCase
{
    public function testThemeHelperRequiresAnApiKeyAndOptIn()
    {
        $plugin = new Plugin($this->app);
        $enabled = $plugin->registerMarkupTags()['functions']['tinypngWebpEnabled'];

        Config::set('winter.tinypng::apiKey', null);
        Config::set('winter.tinypng::webp', true);
        $this->assertFalse($enabled());

        Config::set('winter.tinypng::apiKey', 'test-key');
        Config::set('winter.tinypng::webp', false);
        $this->assertFalse($enabled());

        Config::set('winter.tinypng::webp', true);
        $this->assertSame(function_exists('imagewebp'), $enabled());
    }

    public static function formats()
    {
        // The temporary file extension belongs to the source, not the output.
        return [
            'native WebP' => ['webp', 'webp', true, true],
            'uppercase WebP' => ['WEBP', 'webp', true, true],
            'WebP disabled' => ['webp', 'webp', false, false],
            'JPEG to WebP' => ['jpg', 'webp', true, true],
            'PNG to WebP disabled' => ['png', 'webp', false, false],
            'WebP source disabled' => ['webp', 'jpeg', false, false],
            'WebP to JPEG' => ['webp', 'jpeg', true, true],
            'JPEG' => ['jpeg', 'jpeg', false, true],
            'unsupported input' => ['gif', 'png', true, false],
            'PNG' => ['png', 'png', false, true],
            'unsupported GIF' => ['jpg', 'gif', true, false],
        ];
    }

    /**
     * @dataProvider formats
     */
    public function testOptimizationUsesOutputFormat($extension, $format, $enabled, $optimize)
    {
        $encode = 'image' . $format;
        if (!function_exists($encode)) {
            $this->markTestSkipped("GD cannot encode $format");
        }

        Config::set('winter.tinypng::apiKey', 'test-key');
        Config::set('winter.tinypng::webp', $enabled);
        Event::forget('system.resizer.afterResize');
        (new Plugin($this->app))->boot();

        $client = $this->createMock(Client::class);
        $requests = [];
        $client->method('request')->willReturnCallback(function ($method) use (&$requests) {
            $requests[] = $method;
            return (object) ['headers' => ['location' => 'test-output'], 'body' => 'optimized'];
        });
        Tinify::setClient($client);

        $path = sys_get_temp_dir() . '/' . bin2hex(random_bytes(8)) . '.' . $extension;
        try {
            $encode(imagecreatetruecolor(2, 2), $path);
            $original = file_get_contents($path);
            $resizer = $this->createMock(ImageResizer::class);
            Event::fire('system.resizer.afterResize', [$resizer, $path]);
            $this->assertSame($optimize ? ['post', 'get'] : [], $requests);
            $this->assertSame($optimize ? 'optimized' : $original, file_get_contents($path));
        } finally {
            Tinify::setKey(null);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
