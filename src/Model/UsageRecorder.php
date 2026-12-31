<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Model;

use Infrangible\UrlRewrite\Model\ResourceModel\Usage;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Records the use of redirects, at most once per day and redirect.
 */
class UsageRecorder
{
    private const SECONDS_PER_DAY = 86400;

    /**
     * @param Usage $usageResource
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected Usage $usageResource,
        protected DateTime $dateTime,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Records the use of a redirect. An error is only logged, because the customer needs the redirect.
     *
     * @param Rewrite $rewrite
     *
     * @return void
     */
    public function record(Rewrite $rewrite): void
    {
        try {
            $usedAt = $this->usageResource->getUsedAt($rewrite->id);
            $yesterday = $this->dateTime->gmtDate(null, $this->dateTime->gmtTimestamp() - self::SECONDS_PER_DAY);

            if ($usedAt === null || $usedAt < $yesterday) {
                $this->usageResource->setUsedAt($rewrite->id, (string)$this->dateTime->gmtDate());
            }
        } catch (Throwable $exception) {
            $this->logger->error($exception);
        }
    }
}
