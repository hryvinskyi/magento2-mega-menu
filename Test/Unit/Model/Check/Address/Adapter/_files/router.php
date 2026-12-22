<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

/**
 * The pages of the local server the HTTP client's tests talk to
 *
 * - `/ok`: 200;
 * - `/no-head`: 405 to HEAD, 200 to GET;
 * - `/moved`: 302 to `/ok`;
 * - `/slow`: 200 after two seconds;
 * - `/endless`: 200, then a body that keeps coming for ten seconds, 8 KB at a time, until the client has gone.
 *
 * The server is a single process, so a page that outlasts its client holds up the next request: both pages end soon
 * after the client leaves.
 */

$uri = $_SERVER['REQUEST_URI'] ?? '';
$path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/ok') {
    file_put_contents('php://output', 'fine');
    return true;
}
if ($path === '/no-head') {
    http_response_code($method === 'HEAD' ? 405 : 200);
    return true;
}
if ($path === '/moved') {
    header('Location: /ok', true, 302);
    return true;
}
if ($path === '/slow') {
    sleep(2);
    file_put_contents('php://output', 'late');
    return true;
}
if ($path === '/endless') {
    $until = microtime(true) + 10;
    while (microtime(true) < $until) {
        file_put_contents('php://output', str_repeat('x', 8192));
        flush();
        if (connection_aborted() === 1) {
            break;
        }
        usleep(100000);
    }
    return true;
}
http_response_code(404);
return true;
