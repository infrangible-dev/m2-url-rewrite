<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\UrlRewrite\Helper\Data;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests reading the settings, which must not lead to more deleted redirects than wanted.
 */
class DataTest extends TestCase
{
    /**
     * Too few days are not accepted.
     *
     * @param string|null $value
     * @param int|null $days
     * @param int $limit
     *
     * @dataProvider getValues
     * @return void
     */
    #[DataProvider('getValues')]
    public function testSettings(?string $value, ?int $days, int $limit): void
    {
        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfig')->willReturn($value);

        $helper = new Data($storeHelper, new Variables());

        $this->assertSame($days, $helper->getDays(1));
        $this->assertSame($limit, $helper->getLimit(1));
    }

    /**
     * Returns the values of the settings with the expected numbers.
     *
     * @return array<string, array{string|null, int|null, int}>
     */
    public static function getValues(): array
    {
        return [
            'default'  => ['365', 365, 365],
            'minimum'  => [' 30 ', 30, 30],
            'too low'  => ['29', null, 29],
            'zero'     => ['0', null, 1000],
            'missing'  => [null, null, 1000],
            'negative' => ['-100', null, 1000]
        ];
    }
}
