<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Magento\Framework\Session\SessionManagerInterface;

/**
 * Lets go of a request whose answer was sent: the person has the whole answer, and their next page does not wait
 *
 * The session is closed first, since the next request of the same person waits for it. The connection is then ended
 * where the server can do so and go on working. Where it cannot, the answer is pushed out and the connection stays
 * open until the work is done: a browser follows a redirect, which is how a save answers, without waiting for that.
 * A browser that closes the connection meanwhile does not cut the work short.
 */
class EndedRequest
{
    private const FINISHERS = ['fastcgi_finish_request', 'litespeed_finish_request'];

    /**
     * @param SessionManagerInterface $session The session the request was made in
     */
    public function __construct(private readonly SessionManagerInterface $session)
    {
    }

    /**
     * Close the session and send the answer off
     *
     * @return void
     */
    public function end(): void
    {
        ignore_user_abort(true);
        $this->session->writeClose();
        foreach (self::FINISHERS as $finish) {
            if (function_exists($finish)) {
                $finish();

                return;
            }
        }
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }
}
