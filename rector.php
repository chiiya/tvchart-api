<?php declare(strict_types=1);

use Rector\Config\RectorConfig;
use Chiiya\CodeStyle\CodeStyle;
use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\Core\Configuration\Option;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

require __DIR__.'/vendor/autoload.php';
require __DIR__.'/bootstrap/app.php';

return static function (RectorConfig $config): void {
    $config->paths([
        app_path(),
        config_path(),
        lang_path(),
        base_path('tests'),
    ]);
    $config->skip([
        __DIR__.'/**/*/node_modules',
        // Chaining the original exception would put the OMDB API key back into Sentry.
        ThrowWithPreviousExceptionRector::class => [app_path('Domain/Clients/OmdbClient.php')],
    ]);
    $config->importNames();
    $config->import(CodeStyle::RECTOR);
};
