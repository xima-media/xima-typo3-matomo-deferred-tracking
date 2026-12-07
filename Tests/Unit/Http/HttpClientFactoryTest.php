<?php

declare(strict_types=1);

namespace Xima\XimaTypo3MatomoDeferredTracking\Tests\Unit\Http;

use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use Xima\XimaTypo3MatomoDeferredTracking\Http\HttpClientFactory;

final class HttpClientFactoryTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']);
    }

    public function testUsesConfiguredTimeoutsAndInheritsProxyButNotTheGlobalTimeout(): void
    {
        $GLOBALS['TYPO3_CONF_VARS'] = ['HTTP' => ['timeout' => 30, 'proxy' => 'http://proxy:3128', 'verify' => '1']];
        $configuration = $this->createMock(ExtensionConfiguration::class);
        $configuration->method('get')->willReturnMap([
            ['xima_typo3_matomo_deferred_tracking', 'timeout', '2'],
            ['xima_typo3_matomo_deferred_tracking', 'connectTimeout', '0.25'],
        ]);

        $client = (new HttpClientFactory($configuration))->create();

        self::assertInstanceOf(Client::class, $client);
        $config = $this->getConfig($client);
        self::assertSame(2.0, $config['timeout']);
        self::assertSame(0.25, $config['connect_timeout']);
        self::assertSame('http://proxy:3128', $config['proxy']);
        self::assertTrue($config['verify']);
        self::assertFalse($config['http_errors']);
    }

    public function testFallsBackToDefaultsWithoutExtensionConfiguration(): void
    {
        $configuration = $this->createMock(ExtensionConfiguration::class);
        $configuration->method('get')->willThrowException(new \RuntimeException('not configured'));

        $config = $this->getConfig((new HttpClientFactory($configuration))->create());

        self::assertSame(2.0, $config['timeout']);
        self::assertSame(0.5, $config['connect_timeout']);
    }

    /**
     * @return array<string, mixed>
     */
    private function getConfig(object $client): array
    {
        $property = new \ReflectionProperty(Client::class, 'config');

        $config = $property->getValue($client);
        self::assertIsArray($config);

        /** @var array<string, mixed> $config */
        return $config;
    }
}
