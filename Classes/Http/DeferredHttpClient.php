<?php

declare(strict_types=1);

namespace Xima\XimaTypo3MatomoDeferredTracking\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\Response;

/**
 * Sends requests after the response has been delivered to the visitor.
 *
 * Under PHP-FPM requests are queued and sent in a shutdown function after
 * fastcgi_finish_request(), so a slow endpoint no longer delays the page.
 * The caller gets an immediate 204 and never sees failures; they are logged
 * here. Other SAPIs (CLI) send synchronously.
 */
final class DeferredHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    private array $queue = [];

    private readonly bool $defer;

    public function __construct(
        private readonly ClientInterface $client,
        private readonly LoggerInterface $logger,
        ?bool $defer = null,
    ) {
        $this->defer = $defer ?? (PHP_SAPI === 'fpm-fcgi' && function_exists('fastcgi_finish_request'));
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        if (!$this->defer) {
            return $this->client->sendRequest($request);
        }

        if ($this->queue === []) {
            register_shutdown_function($this->finishAndSend(...));
        }
        $this->queue[] = $request;

        return new Response(null, 204);
    }

    /**
     * Sends all queued requests and logs failures.
     */
    public function sendQueued(): void
    {
        $queue = $this->queue;
        $this->queue = [];

        foreach ($queue as $request) {
            $uri = (string)$request->getUri()->withQuery('');
            try {
                $response = $this->client->sendRequest($request);
                if ($response->getStatusCode() >= 300) {
                    $this->logger->error('Deferred request failed with status {status}', [
                        'status' => $response->getStatusCode(),
                        'uri' => $uri,
                    ]);
                }
            } catch (ClientExceptionInterface $e) {
                $this->logger->error('Deferred request failed: {message}', [
                    'message' => $e->getMessage(),
                    'uri' => $uri,
                ]);
            }
        }
    }

    private function finishAndSend(): void
    {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        $this->sendQueued();
    }
}
