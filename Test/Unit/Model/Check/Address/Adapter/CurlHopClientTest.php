<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\Adapter\CurlHopClient;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopClientInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressValueFactoryFake;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * One request over curl, to a server this test starts on the loopback address: it goes to the address it is given
 * whatever the name service says and whatever proxy the environment names, follows no redirect, stops reading a body
 * past 64 KB and gives up when its time is over
 */
class CurlHopClientTest extends TestCase
{
    /**
     * A name that never resolves, so only the address given can lead the request anywhere
     */
    private const NAME = 'checked.invalid';

    private const START_ATTEMPTS = 5;
    private const START_SECONDS = 5.0;
    private const STOP_SECONDS = 3.0;

    /**
     * @var Process|null the local server process
     */
    private static ?Process $server = null;

    /**
     * @var int the port the local server listens on
     */
    private static int $port = 0;

    /**
     * Starts the local server on a free port, on another port when this one is taken before the server holds it
     */
    public static function setUpBeforeClass(): void
    {
        $failures = [];
        for ($attempt = 0; $attempt < self::START_ATTEMPTS; $attempt++) {
            $failure = self::start();
            if ($failure === null) {
                return;
            }
            $failures[] = $failure;
        }
        self::fail('The local server did not start: ' . implode(' | ', $failures));
    }

    /**
     * Stops the local server, also when a test failed
     */
    public static function tearDownAfterClass(): void
    {
        self::stop();
    }

    public function testTheRequestGoesToTheAddressItWasGivenForTheName(): void
    {
        self::assertSame([200, ''], $this->request(HopClientInterface::METHOD_GET, '/ok'));
    }

    public function testTheRequestIgnoresAProxyTheEnvironmentNames(): void
    {
        putenv('http_proxy=http://127.0.0.1:9');
        try {
            $answer = $this->request(HopClientInterface::METHOD_GET, '/ok');
        } finally {
            putenv('http_proxy');
        }

        self::assertSame([200, ''], $answer);
    }

    public function testHeadAsksWithHeadAndGetWithGet(): void
    {
        self::assertSame(
            [[405, ''], [200, '']],
            [
                $this->request(HopClientInterface::METHOD_HEAD, '/no-head'),
                $this->request(HopClientInterface::METHOD_GET, '/no-head'),
            ]
        );
    }

    public function testARedirectIsReportedNotFollowed(): void
    {
        self::assertSame([302, '/ok'], $this->request(HopClientInterface::METHOD_HEAD, '/moved'));
    }

    public function testABodyPast64KilobytesStopsTheRequestWithTheStatusAlreadyAnswered(): void
    {
        $started = microtime(true);
        $answer = $this->request(HopClientInterface::METHOD_GET, '/endless', 6.0);

        self::assertSame([[200, ''], true], [$answer, microtime(true) - $started < 3.0]);
    }

    public function testARequestThatOutlastsItsTimeHasNoAnswer(): void
    {
        $started = microtime(true);
        $answer = $this->request(HopClientInterface::METHOD_GET, '/slow', 1.0);

        self::assertSame([[0, ''], true], [$answer, microtime(true) - $started < 2.5]);
    }

    /**
     * @return array{int, string}
     */
    private function request(string $method, string $path, float $seconds = 5.0): array
    {
        $values = new AddressValueFactoryFake();
        $target = $values->target(
            'http://' . self::NAME . ':' . self::$port . $path,
            self::NAME,
            self::$port,
            '127.0.0.1'
        );
        $answer = (new CurlHopClient($values))->request($method, $target, $seconds);

        return [$answer->getStatus(), $answer->getLocation()];
    }

    /**
     * Starts one server process, as a single process that no worker outlives, and waits until it answers
     *
     * A server that runs and does not answer fails the test at once; one that ends at once (its port taken since it
     * was chosen) is reported, so that another port is tried.
     *
     * @return string|null why the process ended; none when it runs
     */
    private static function start(): ?string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            return 'no free port';
        }
        $name = (string)stream_socket_get_name($socket, false);
        fclose($socket);
        $port = (int)substr($name, (int)strrpos($name, ':') + 1);
        $server = new Process(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/_files/router.php'],
            null,
            ['PHP_CLI_SERVER_WORKERS' => '1'],
            null,
            null
        );
        $server->start();
        self::$server = $server;
        self::$port = $port;
        $until = microtime(true) + self::START_SECONDS;
        while (microtime(true) < $until) {
            if (!$server->isRunning()) {
                $reason = 'port ' . $port . ' is taken or the process ended: ' . trim($server->getErrorOutput());
                self::stop();

                return $reason;
            }
            if (self::answers($port)) {
                return null;
            }
            usleep(50000);
        }
        self::stop();
        self::fail('The local server runs on port ' . $port . ' but did not answer within ' . self::START_SECONDS . ' seconds.');
    }

    /**
     * Whether the router of this test answers on the port: another listener on it would not say what the router says
     */
    private static function answers(int $port): bool
    {
        set_error_handler(static fn (): bool => true);
        try {
            $connection = stream_socket_client('tcp://127.0.0.1:' . $port, $code, $message, 1.0);
            if ($connection === false) {
                return false;
            }
            stream_set_timeout($connection, 1);
            fwrite($connection, "GET /ok HTTP/1.0\r\n\r\n");
            $answer = (string)stream_get_contents($connection);
            fclose($connection);
        } finally {
            restore_error_handler();
        }

        return str_contains($answer, ' 200 ') && str_ends_with($answer, 'fine');
    }

    /**
     * Ends the server process: asks it to stop, and kills it when it does not stop in time
     */
    private static function stop(): void
    {
        self::$server?->stop(self::STOP_SECONDS);
        self::$server = null;
    }
}
