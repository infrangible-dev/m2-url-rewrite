<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Test\Unit\Model;

use Infrangible\UrlRewrite\Model\RequestPaths;
use PHPUnit\Framework\TestCase;

/**
 * Tests which request paths fit to a request.
 */
class RequestPathsTest extends TestCase
{
    /**
     * Requests without query string are left to Magento.
     *
     * @return void
     */
    public function testWithoutQuery(): void
    {
        $this->assertSame([], (new RequestPaths())->getPathsWithQuery('/shoes.html', '/shoes.html'));
        $this->assertSame([], (new RequestPaths())->getPathsWithQuery('/shoes.html', '/shoes.html?'));
    }

    /**
     * The path of an old shop can contain "index.php", which Magento removes.
     *
     * @return void
     */
    public function testIndexPhp(): void
    {
        $this->assertSame(
            ['index.php?cl=details&id=5', '?cl=details&id=5'],
            (new RequestPaths())->getPathsWithQuery('/', '/index.php?cl=details&id=5')
        );
    }

    /**
     * The query string can be saved encoded or decoded.
     *
     * @return void
     */
    public function testEncodedQuery(): void
    {
        $this->assertSame(
            ['search?q=gr%C3%BCn', 'search?q=grün'],
            (new RequestPaths())->getPathsWithQuery('/search', '/search?q=gr%C3%BCn')
        );
    }

    /**
     * Invalid and too long paths cannot be saved, so they are not searched.
     *
     * @return void
     */
    public function testInvalidPaths(): void
    {
        $this->assertSame(
            ['search?q=%FF'],
            (new RequestPaths())->getPathsWithQuery('/search', '/search?q=%FF')
        );
        $this->assertSame(
            [],
            (new RequestPaths())->getPathsWithQuery('/search', '/search?q=' . str_repeat('a', 300))
        );
    }

    /**
     * Magento accepts paths with and without slash at the end.
     *
     * @return void
     */
    public function testPaths(): void
    {
        $this->assertSame(['shoes', 'shoes/'], (new RequestPaths())->getPaths('/shoes/'));
    }
}
