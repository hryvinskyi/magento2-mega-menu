<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Plugin;

use Hryvinskyi\MegaMenu\Model\Tick\EndedRequest;
use Hryvinskyi\MegaMenu\Model\Tick\FollowNow;
use Magento\Framework\App\Request\Http as Request;
use Magento\Framework\App\Response\Http as Response;
use Psr\Log\LoggerInterface;

/**
 * Brings the written menus up to date with what a person changed in the admin, after the answer to the change
 *
 * Declared for the admin area alone: what an API, a console command, a queue or a scheduled job changes is followed
 * by the scheduled pass. Every change a person makes in the admin is a request that sends something; a page that is
 * only looked at does nothing here. The change is stored and answered by now, so whatever fails is logged and goes
 * no further.
 */
class FollowChangesAfterResponse
{
    private const FAILED = 'The mega menus could not be brought up to date after a change in the admin.';

    /**
     * @param Request $request
     * @param EndedRequest $ended
     * @param FollowNow $follow
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Request $request,
        private readonly EndedRequest $ended,
        private readonly FollowNow $follow,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Follow what the request changed, once its answer is sent
     *
     * @param Response $subject
     * @return void
     */
    public function afterSendResponse(Response $subject): void
    {
        if (!$this->request->isPost()) {
            return;
        }
        try {
            $this->ended->end();
            $this->follow->run();
        } catch (\Throwable $failure) {
            $this->logger->error(self::FAILED, ['exception' => $failure]);
        }
    }
}
