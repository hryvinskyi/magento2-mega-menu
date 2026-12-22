<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\AttemptReportingInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Psr\Log\LoggerInterface;

/**
 * @phpstan-import-type Job from ReviewData
 * @phpstan-import-type Basis from Snapshot
 * @phpstan-import-type Pending from Candidates
 * @phpstan-import-type Signals from SuggestionsInterface as Totals
 * @phpstan-type Result array{signals:Totals,pending:list<Pending>,askedAt:?string,failed:bool}
 */
class Generation
{
    /**
     * @param Settings $settings
     * @param SignalsInterface $signals
     * @param UtcClockInterface $clock
     * @param Shop $shop
     * @param Context $context
     * @param ProviderPoolInterface $providers
     * @param ModelProposals $proposals
     * @param Candidates $candidates
     * @param Decision $decision
     * @param Panels $panels
     * @param HeaderClicks $header
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Settings $settings,
        private readonly SignalsInterface $signals,
        private readonly UtcClockInterface $clock,
        private readonly Shop $shop,
        private readonly Context $context,
        private readonly ProviderPoolInterface $providers,
        private readonly ModelProposals $proposals,
        private readonly Candidates $candidates,
        private readonly Decision $decision,
        private readonly Panels $panels,
        private readonly HeaderClicks $header,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Compute shop changes independently and validate each candidate before review.
     *
     * @param Job $job
     * @param Basis $basis
     * @return Result
     */
    public function generate(array $job, array $basis): array
    {
        if (!$this->settings->enabled()) {
            throw new \DomainException();
        }
        $facts = $this->signals->read($job['menu'], $job['store']);
        $signals = [
            'from' => $facts['from'], 'to' => $facts['to'], 'clicks' => array_sum($facts['hits']),
            'categories' => count($facts['categories']),
            'searches' => $facts['read']['searches'], 'terms' => $facts['read']['terms'],
        ];
        $initial = $job['initial'];
        if ($initial) {
            $facts['clicked'] = $this->header->of($job['store'], $facts['from'], $facts['to']);
        }
        $draft = $basis['tree'];
        $base = $basis['base'];
        $code = $facts['code'];
        $answers = $job['decisions'];
        $fingerprint = $basis['fingerprint'];
        $rows = $initial ? [] : $this->shop->propose(
            $draft,
            $facts,
            fn (string $id, int $value, int $total): bool =>
                $this->decision->eligible($answers[$id] ?? null, $fingerprint, false, $value, $total)
        );
        $askedAt = $job['askedAt'];
        $failed = $initial;
        try {
            $translate = $this->settings->translate();
            $wording = $this->settings->wording();
            $provider = $this->settings->ai() && ($initial || $translate || $wording)
                ? $this->providers->available() : null;
            if ($provider !== null) {
                $input = $this->context->build(
                    $draft,
                    $base,
                    $facts,
                    $initial,
                    $translate,
                    $wording,
                    fn (string $id): bool => $this->decision->eligible($answers[$id] ?? null, $fingerprint, true),
                    $initial || !$wording ? [] : $this->panels->of($base, $job['store'])
                );
                $started = $this->clock->now()->format(Instant::FORMAT);
                try {
                    $output = $provider->propose($input);
                } finally {
                    $attempted = $provider instanceof AttemptReportingInterface ? $provider->attempted() : true;
                    if ($attempted) {
                        $askedAt = $started;
                    }
                }
                $proposed = $this->proposals->build($input, $output, $draft, $base, $facts);
                $rows = array_merge($rows, $proposed);
                $failed = $initial && $proposed === [];
            }
        } catch (\Throwable $failure) {
            $this->logger->error(
                'A provider could not propose changes to a mega menu.',
                ['menu' => $job['menu'], 'store' => $job['store'], 'exception' => $failure]
            );
            $failed = true;
        }
        $pending = [];
        foreach ($rows as $row) {
            $item = $row['item'];
            if (!$this->decision->eligible(
                $answers[$item['id']] ?? null,
                $fingerprint,
                $item['ai'],
                $row['value'],
                $row['total']
            )) {
                continue;
            }
            try {
                $this->candidates->apply($item['action'] === 'regroup' ? $base : $draft, [$row], $code, null);
                $pending[] = $row;
            } catch (\DomainException | InvalidTreeException) {
                $failed = true;
            }
        }
        return compact('signals', 'pending', 'askedAt', 'failed');
    }
}
