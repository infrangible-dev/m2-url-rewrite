<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Test\Unit\Model;

use Infrangible\UrlRewrite\Model\ResourceModel\Usage;
use Infrangible\UrlRewrite\Model\Rewrite;
use Infrangible\UrlRewrite\Model\UsageRecorder;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Tests recording the use of redirects.
 */
class UsageRecorderTest extends TestCase
{
    /**
     * The use is saved at most once per day.
     *
     * @param string|null $usedAt
     * @param int $writes
     *
     * @dataProvider getUsages
     * @return void
     */
    #[DataProvider('getUsages')]
    public function testRecord(?string $usedAt, int $writes): void
    {
        $usageResource = $this->createMock(Usage::class);
        $usageResource->method('getUsedAt')->willReturn($usedAt);
        $usageResource->expects($this->exactly($writes))->method('setUsedAt')->with(5, '2026-12-31 12:00:00');

        $recorder = $this->createRecorder($usageResource, $this->createStub(LoggerInterface::class));
        $recorder->record($this->createRewrite());
    }

    /**
     * Returns the times of the previous use with the expected number of writes.
     *
     * @return array<string, array{string|null, int}>
     */
    public static function getUsages(): array
    {
        return [
            'never'      => [null, 1],
            'last week'  => ['2026-12-24 12:00:00', 1],
            'some hours' => ['2026-12-31 08:00:00', 0]
        ];
    }

    /**
     * The customer is redirected, even if the use cannot be saved.
     *
     * @return void
     */
    public function testError(): void
    {
        $usageResource = $this->createStub(Usage::class);
        $usageResource->method('getUsedAt')->willThrowException(new RuntimeException('Table is missing'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->createRecorder($usageResource, $logger)->record($this->createRewrite());
    }

    /**
     * Creates a redirect.
     *
     * @return Rewrite
     */
    private function createRewrite(): Rewrite
    {
        return new Rewrite(5, 'old.html', 'new.html', 301);
    }

    /**
     * Creates the recorder at noon of the last day of the year 2026.
     *
     * @param Usage $usageResource
     * @param LoggerInterface $logger
     *
     * @return UsageRecorder
     */
    private function createRecorder(Usage $usageResource, LoggerInterface $logger): UsageRecorder
    {
        $now = 1798718400;

        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn($now);
        $dateTime->method('gmtDate')->willReturnCallback(
            static fn (?string $format = null, ?int $time = null): string => gmdate('Y-m-d H:i:s', $time ?? $now)
        );

        return new UsageRecorder($usageResource, $dateTime, $logger);
    }
}
