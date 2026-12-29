<?php namespace Winter\TinyPNG;

use Log;
use Event;
use Config;
use Tinify\Tinify;
use Tinify\Source;
use System\Classes\PluginBase;

/**
 * TinyPNG Plugin Information File
 */
class Plugin extends PluginBase
{
    /**
     * Returns information about this plugin.
     *
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'        => 'TinyPNG',
            'description' => 'Automatically optimize resized images with TinyPNG',
            'author'      => 'Winter CMS',
            'icon'        => 'icon-bolt',
            'replaces'    => ['LukeTowers.TinyPNG' => '<=1.0.5'],
        ];
    }

    /**
     * Let themes offer a WebP source when the default resizer can encode it.
     */
    public function registerMarkupTags()
    {
        return [
            'functions' => [
                'tinypngWebpEnabled' => function () {
                    return Config::get('winter.tinypng::apiKey')
                        && Config::get('winter.tinypng::webp', false)
                        && function_exists('imagewebp');
                },
            ],
        ];
    }

    /**
     * Boot method, called right before the request route.
     *
     * @return void
     */
    public function boot()
    {
        if ($apiKey = Config::get('winter.tinypng::apiKey')) {
            Tinify::setKey($apiKey);

            // Process as late in the filter collection as possible to optimize the finished product
            Event::listen('system.resizer.afterResize', function ($resizer, $tempPath) {
                // Winter keeps the source extension even when the resize changes
                // the format. Check both before submitting a billable compression.
                $extension = pathinfo($tempPath, PATHINFO_EXTENSION);
                $formats = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG];
                if (Config::get('winter.tinypng::webp', false)) {
                    $formats['webp'] = IMAGETYPE_WEBP;
                    $extension = strtolower($extension);
                }
                if (!isset($formats[$extension])) {
                    return;
                }

                $type = @getimagesize($tempPath)[2] ?? null;
                if (in_array($type, $formats, true)) {
                    try {
                        $source = Source::fromFile($tempPath);
                        $source->toFile($tempPath);
                    } catch (\Exception $ex) {
                        $resizedImage = $resizer->getResizedUrl();
                        $sourcePath = $resizer->getConfig()['image']['path'];

                        // Log errors without breaking the resizing process
                        Log::info("TinyPNG failed to process $resizedImage (originally: $sourcePath). Error: " . $ex->getMessage());
                    }
                }
            }, -9999);
        }
    }
}
