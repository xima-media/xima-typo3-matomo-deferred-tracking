<?php

declare(strict_types=1);

namespace Xima\XimaTypo3MatomoDeferredTracking\DependencyInjection;

use Pagemachine\MatomoTracking\Tracking\ActionTracker;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Xima\XimaTypo3MatomoDeferredTracking\Http\DeferredHttpClient;

/**
 * Injects the deferred client into the Matomo ActionTracker.
 *
 * Runs after all Services files are loaded, so it wins over definitions of
 * pagemachine/typo3-matomo-tracking or a site package regardless of load order.
 */
final class ActionTrackerHttpClientPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(ActionTracker::class)) {
            return;
        }

        $container->getDefinition(ActionTracker::class)
            ->setArgument('$httpClient', new Reference(DeferredHttpClient::class));
    }
}
