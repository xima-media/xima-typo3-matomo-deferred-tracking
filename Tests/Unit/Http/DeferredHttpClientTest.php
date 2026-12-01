<?php

declare(strict_types=1);

namespace Xima\XimaTypo3MatomoDeferredTracking\Tests\Unit\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\AbstractLogger;
use Xima\XimaTypo3MatomoDeferredTracking\Http\DeferredHttpClient;

final class DeferredHttpClientTest extends TestCase
{
    private RecordingClient $inner;

    private RecordingLogger $logger;

    protected function setUp(): void
    {
        $this->inner = new RecordingClient();
        $this->logger = new RecordingLogger();
    }

    public function testSendsSynchronouslyWithoutDeferral(): void
    {
        $this->inner->response = new Response(200);
        $client = new DeferredHttpClient($this->inner, $this->logger, false);

        $response = $client->sendRequest(new Request('POST', 'https://matomo.example.com/matomo.php'));

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(1, $this->inner->requests);
    }

    public function testQueuesRequestsAndAnswersWith204WhenDeferred(): void
    {
        $client = new DeferredHttpClient($this->inner, $this->logger, true);

        $response = $client->sendRequest(new Request('POST', 'https://matomo.example.com/matomo.php'));
        $client->sendRequest(new Request('POST', 'https://matomo.example.com/matomo.php'));

        self::assertSame(204, $response->getStatusCode());
        self::assertSame([], $this->inner->requests);

        $client->sendQueued();

        self::assertCount(2, $this->inner->requests);
        self::assertSame([], $this->logger->records);
    }

    public function testSendQueuedEmptiesTheQueue(): void
    {
        $client = new DeferredHttpClient($this->inner, $this->logger, true);
        $client->sendRequest(new Request('POST', 'https://matomo.example.com/matomo.php'));

        $client->sendQueued();
        $client->sendQueued();

        self::assertCount(1, $this->inner->requests);
    }

    public function testLogsErrorStatusWithoutQuery(): void
    {
        $this->inner->response = new Response(500);
        $client = new DeferredHttpClient($this->inner, $this->logger, true);
        $client->sendRequest(new Request('POST', 'https://matomo.example.com/matomo.php?token_auth=secret'));

        $client->sendQueued();

        self::assertCount(1, $this->logger->records);
        self::assertSame('error', $this->logger->records[0]['level']);
        self::assertSame(500, $this->logger->records[0]['context']['status']);
        self::assertSame('https://matomo.example.com/matomo.php', $this->logger->records[0]['context']['uri']);
    }

    public function testLogsClientExceptions(): void
    {
        $request = new Request('POST', 'https://matomo.example.com/matomo.php');
        $this->inner->exception = new ConnectException('cURL error 28: Operation timed out', $request);
        $client = new DeferredHttpClient($this->inner, $this->logger, true);
        $client->sendRequest($request);

        $client->sendQueued();

        self::assertCount(1, $this->logger->records);
        $message = $this->logger->records[0]['context']['message'];
        self::assertIsString($message);
        self::assertStringContainsString('cURL error 28', $message);
    }
}

final class RecordingClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    public ResponseInterface $response;

    public ?\Throwable $exception = null;

    public function __construct()
    {
        $this->response = new Response(204);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->response;
    }
}

final class RecordingLogger extends AbstractLogger
{
    /** @var list<array{level: mixed, message: string|\Stringable, context: array<mixed>}> */
    public array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => $message, 'context' => $context];
    }
}
