<?php

declare(strict_types=1);

namespace Xima\XimaTypo3MatomoDeferredTracking\Http;

use GuzzleHttp\Client;
use Psr\Http\Client\ClientInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Creates the HTTP client for tracking requests: TYPO3's proxy, TLS and header
 * settings, but an own short timeout instead of $GLOBALS['TYPO3_CONF_VARS']['HTTP']['timeout'].
 */
final class HttpClientFactory
{
    private const EXTENSION_KEY = 'xima_typo3_matomo_deferred_tracking';

    private const INHERITED_OPTIONS = ['proxy', 'verify', 'cert', 'ssl_key', 'headers', 'version'];

    public function __construct(
        private readonly ExtensionConfiguration $extensionConfiguration,
    ) {
    }

    public function create(): ClientInterface
    {
        $typo3ConfVars = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
        $typo3Options = is_array($typo3ConfVars) && is_array($typo3ConfVars['HTTP'] ?? null) ? $typo3ConfVars['HTTP'] : [];
        $options = array_filter(
            array_intersect_key($typo3Options, array_flip(self::INHERITED_OPTIONS)),
            static fn(mixed $value): bool => $value !== '' && $value !== null,
        );
        if (isset($options['verify'])) {
            $options['verify'] = filter_var($options['verify'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $options['verify'];
        }

        return new Client([
            ...$options,
            'timeout' => $this->getSeconds('timeout', 2.0),
            'connect_timeout' => $this->getSeconds('connectTimeout', 0.5),
            // Let the tracker and the deferred client evaluate the status code themselves
            'http_errors' => false,
        ]);
    }

    private function getSeconds(string $option, float $default): float
    {
        try {
            $value = $this->extensionConfiguration->get(self::EXTENSION_KEY, $option);
        } catch (\Throwable) {
            return $default;
        }

        return is_numeric($value) && (float)$value > 0 ? (float)$value : $default;
    }
}
