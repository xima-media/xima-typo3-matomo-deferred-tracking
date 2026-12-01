<?php

declare(strict_types=1);

namespace Xima\XimaTypo3MatomoDeferredTracking\Tests\Unit\DependencyInjection;

use Pagemachine\MatomoTracking\Tracking\ActionTracker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Xima\XimaTypo3MatomoDeferredTracking\DependencyInjection\ActionTrackerHttpClientPass;
use Xima\XimaTypo3MatomoDeferredTracking\Http\DeferredHttpClient;

final class ActionTrackerHttpClientPassTest extends TestCase
{
    public function testReplacesTheHttpClientOfTheActionTracker(): void
    {
        $container = new ContainerBuilder();
        $container->register(ActionTracker::class)
            ->setArgument('$httpClient', new Reference('some.other.client'));

        (new ActionTrackerHttpClientPass())->process($container);

        $argument = $container->getDefinition(ActionTracker::class)->getArgument('$httpClient');
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame(DeferredHttpClient::class, (string)$argument);
    }

    public function testDoesNothingWithoutActionTracker(): void
    {
        $container = new ContainerBuilder();

        (new ActionTrackerHttpClientPass())->process($container);

        self::assertFalse($container->hasDefinition(ActionTracker::class));
    }
}
