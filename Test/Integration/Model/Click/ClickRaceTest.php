<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Click;

use Hryvinskyi\MegaMenu\Model\Click\ClickTotalsInterface;
use Hryvinskyi\MegaMenu\Model\Click\WrittenSnapshots;
use Hryvinskyi\MegaMenu\Model\Click\WrittenSnapshotsInterface;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[DbIsolation(false)]
class ClickRaceTest extends TestCase
{
    private const WHEN = '2030-01-01 10:00:00';
    private const DAY = '2030-01-01';

    public function testOverlappingIncrementsBothReachOneRow(): void
    {
        $totals = Objects::get(ClickTotalsInterface::class);
        $db = Objects::get(ResourceConnection::class)->getConnection();
        $id = Menus::stored('click-race-test', 'Sample', [1])->getId();
        try {
            Menus::versionStore()->insertRegular(
                $id,
                1,
                '{"v":1,"kids":[{"id":"a","k":"item","t":{"*":"A"},"link":{"k":"url","u":"/a"}}]}',
                Menus::design(),
                self::WHEN,
                self::WHEN,
                'admin',
                ''
            );
            Objects::create(PairWriter::class, ['clock' => new UtcClockFake(self::WHEN)])->write($id, 1);
            $menu = Objects::get(WrittenMenuLookupInterface::class)->writtenMenuOf($id, 1);
            self::assertNotNull($menu);
            $rev = $menu->getHead()->getRevision();
            $snapshot = Objects::get(WrittenSnapshotsInterface::class)->snapshot($id, 1, $rev, self::WHEN);
            self::assertNotNull($snapshot);
            $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            self::assertIsArray($sockets);
            [$reader, $writer] = $sockets;
            $db->beginTransaction();
            self::assertTrue($totals->increment($id, 1, $rev, $snapshot, self::DAY, 'a', 'a', false));
            $pid = pcntl_fork();
            self::assertNotSame(-1, $pid);
            if ($pid === 0) {
                fclose($reader);
                $this->otherClick($writer, $id, $rev, $snapshot);
            }
            fclose($writer);
            $connectionId = (int)fgets($reader);
            $waiting = false;
            for ($step = 0; $step < 100 && !$waiting; ++$step) {
                usleep(50000);
                $waiting = (bool)$db->fetchOne(
                    "SELECT 1 FROM information_schema.processlist WHERE id = ? AND info LIKE '%mega_menu_click%'",
                    [$connectionId]
                );
            }
            $db->commit();
            $result = stream_get_contents($reader);
            fclose($reader);
            pcntl_waitpid($pid, $status);
            self::assertSame('counted', $result);
            self::assertTrue($waiting, 'The second connection must overlap the first transaction.');
            $report = Objects::get(ClickReportInterface::class);
            self::assertSame([2], array_column($report->daily($id, [1], self::DAY, self::DAY), 'clicks'));
        } finally {
            if ($db->getTransactionLevel() > 0) {
                $db->rollBack();
            }
            Menus::deletion()->delete($id);
        }
    }

    /**
     * A fork must leave the inherited connection open for its parent.
     *
     * @param resource $writer
     * @param array{writtenAt:string,source:array{regular:int,effective:int,revision:int}} $snapshot
     */
    private function otherClick($writer, int $id, string $rev, array $snapshot): never
    {
        try {
            $resource = Objects::create(ResourceConnection::class);
            $totals = Objects::create(ClickTotalsInterface::class, [
                'resource' => $resource,
                'snapshots' => Objects::create(WrittenSnapshots::class, ['resource' => $resource]),
            ]);
            fwrite($writer, (string)$resource->getConnection()->fetchOne('SELECT CONNECTION_ID()') . "\n");
            $ok = $totals->increment($id, 1, $rev, $snapshot, self::DAY, 'a', 'a', false);
            fwrite($writer, $ok ? 'counted' : 'refused');
        } catch (\Throwable $error) {
            fwrite($writer, "0\n" . $error::class);
        }
        fclose($writer);
        posix_kill(posix_getpid(), SIGKILL);
        throw new \LogicException('The fork did not terminate.');
    }
}
