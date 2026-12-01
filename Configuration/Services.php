<?php

declare(strict_types=1);

use Psr\Http\Client\ClientInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Xima\XimaTypo3MatomoDeferredTracking\DependencyInjection\ActionTrackerHttpClientPass;
use Xima\XimaTypo3MatomoDeferredTracking\Http\DeferredHttpClient;
use Xima\XimaTypo3MatomoDeferredTracking\Http\HttpClientFactory;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator, ContainerBuilder $container): void {
    $services = $configurator->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->private();

    $services->set(HttpClientFactory::class);

    $services->set('xima_typo3_matomo_deferred_tracking.http_client', ClientInterface::class)
        ->factory([service(HttpClientFactory::class), 'create']);

    $services->set(DeferredHttpClient::class)
        ->arg('$client', service('xima_typo3_matomo_deferred_tracking.http_client'));

    $container->addCompilerPass(new ActionTrackerHttpClientPass());
};
