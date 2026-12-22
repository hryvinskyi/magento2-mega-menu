<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Plugin;

use Hryvinskyi\MegaMenu\Model\Tick\EndedRequest;
use Hryvinskyi\MegaMenu\Model\Tick\FollowNow;
use Hryvinskyi\MegaMenu\Plugin\FollowChangesAfterResponse;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Magento\Framework\App\Request\Http as Request;
use Magento\Framework\App\Response\Http as Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A person's change is followed after the answer to it, once the person has the answer and the session is free
 */
class FollowChangesAfterResponseTest extends TestCase
{
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
    }

    /**
     * @return array<string, array{bool, list<string>}>
     */
    public static function requests(): array
    {
        return [
            'a request that sends something' => [true, ['the request is ended', 'the menus follow']],
            'a page that is only looked at' => [false, []],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('requests')]
    public function testTheMenusFollowARequestThatSendsSomethingOnceItIsEnded(bool $isPost, array $expected): void
    {
        $done = [];

        $this->send($isPost, static function () use (&$done): void {
            $done[] = 'the menus follow';
        }, static function () use (&$done): void {
            $done[] = 'the request is ended';
        });

        self::assertSame($expected, $done);
    }

    public function testWhatFailsAfterTheAnswerIsLoggedAndNeverReachesTheRequest(): void
    {
        $failure = new \Error('The writer cannot be built.');

        $this->send(true, static fn () => throw $failure);

        self::assertSame([$failure], array_column(array_column($this->logger->entries, 'context'), 'exception'));
    }

    /**
     * Send the answer of a request
     *
     * @param bool $isPost
     * @param \Closure(): void $follow What following the change does
     * @param (\Closure(): void)|null $end What ending the request does
     */
    private function send(bool $isPost, \Closure $follow, ?\Closure $end = null): void
    {
        $request = $this->createStub(Request::class);
        $request->method('isPost')->willReturn($isPost);
        $ended = $this->createStub(EndedRequest::class);
        $ended->method('end')->willReturnCallback($end ?? static function (): void {
        });
        $following = $this->createStub(FollowNow::class);
        $following->method('run')->willReturnCallback($follow);

        (new FollowChangesAfterResponse($request, $ended, $following, $this->logger))
            ->afterSendResponse($this->createStub(Response::class));
    }
}
