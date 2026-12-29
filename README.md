# About

Automatically optimizes resized images with TinyPNG.

# Configuration

If you are using the [`.env` file](https://wintercms.com/docs/setup/configuration#dotenv-configuration) for configuration, simply add your [TinyPNG API Key](https://tinypng.com/dashboard/api) to the environment file as `TINYPNG_API_KEY`. If you are not using the `.env` file, simply copy `plugins/winter/tinypng/config/config.php` to `config/winter/tinypng/config.php` and change the value of `apiKey`.

That's it! This plugin will then start automatically optimizing images resized with the `| resize()` filter provided by the Winter CMS core.

>**NOTE:** This plugin will not cause existing resized images to be regenerated. If you would like to regenerate existing images then delete the existing generated images and the resizer will automatically regenerate them for you.

## WebP

Set `TINYPNG_WEBP=true` in `.env` (or `'webp' => true` in the plugin configuration) to optimize resized WebP images, including WebP files generated from JPEG or PNG. This is off by default. With WebP disabled, the plugin only optimizes resizes where both the source and the output are JPEG or PNG. If your theme already requests WebP output from JPEG or PNG, turn this setting on to keep optimizing those variants.

To serve WebP with a JPEG or PNG fallback, use Winter's `extension` option and a `<picture>` element in your theme. For example, given a JPEG or PNG URL in `image`:

```twig
<picture>
    {% if tinypngWebpEnabled() %}
        <source type="image/webp" srcset="{{ image|resize(800, 600, { extension: 'webp' }) }}">
    {% endif %}
    <img src="{{ image|resize(800, 600) }}" alt="">
</picture>
```

The helper checks the API key, the WebP setting and GD's WebP encoder. Use a Winter version that supports the `extension` option. The browser chooses the WebP source if supported and otherwise uses the original format. Winter generates and caches each size and format on demand. If both formats are requested, each may count as a separate TinyPNG compression. Enabling WebP does not generate extra copies for existing `resize` calls.

# Installation

To install from the [Marketplace](https://wintercms.com/plugin/winter-tinypng), click on the "Add to Project" button and then select the project you wish to add it to. Once the plugin has been added to the project, go to the backend and check for updates to pull in the plugin.

To install from the backend, go to **Settings -> Updates & Plugins -> Install Plugins** and then search for `Winter.TinyPNG`.

To install from [the repository](https://github.com/winter/wn-tinypng-plugin), clone it into **plugins/winter/tinypng** and then run `composer update` from your project root in order to pull in the dependencies.

To install it with Composer, run `composer require winter/wn-tinypng-plugin` from your project root.
