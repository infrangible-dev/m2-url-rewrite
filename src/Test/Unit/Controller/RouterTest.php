<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Test\Unit\Controller;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\UrlRewrite\Controller\Router;
use Infrangible\UrlRewrite\Model\RequestPaths;
use Infrangible\UrlRewrite\Model\ResourceModel\Rewrites;
use Infrangible\UrlRewrite\Model\Rewrite;
use Infrangible\UrlRewrite\Model\UsageRecorder;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\Action\Redirect;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Response\Http as Response;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use PHPUnit\Framework\TestCase;

/**
 * Tests the rewrites with query string.
 */
class RouterTest extends TestCase
{
    /**
     * Relative targets lead to the shop, complete ones stay as they are. The most exact rewrite is used.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testRedirect(): void
    {
        $relative = new Rewrite(1, 'index.php?id=5', 'shoes.html', 301);
        $external = new Rewrite(2, 'index.php?id=5', 'https://example.com/', 302);
        $other = new Rewrite(3, '?id=5', 'bags.html', 301);

        $this->assertInstanceOf(Redirect::class, $this->match([$other, $relative], 'https://shop/shoes.html', 301));
        $this->assertInstanceOf(Redirect::class, $this->match([$external], 'https://example.com/', 302));
    }

    /**
     * Internal rewrites are forwarded, without recording a use.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testForward(): void
    {
        $this->assertInstanceOf(
            Forward::class,
            $this->match([new Rewrite(1, 'index.php?id=5', 'catalog/product/view/id/5', 0)], null, 0)
        );
    }

    /**
     * Without a rewrite or with one that leads to itself, the next router is asked.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testNoRewrite(): void
    {
        $this->assertNull($this->match([], null, 0));
        $this->assertNull($this->match([new Rewrite(1, 'index.php?id=5', 'index.php?id=5', 301)], null, 0));
    }

    /**
     * The routers are asked again after an internal rewrite, which must not be used a second time.
     *
     * @return void
     * @throws NoSuchEntityException
     */
    public function testForwarded(): void
    {
        $this->assertNull(
            $this->match([new Rewrite(1, 'index.php?id=5', 'shoes.html', 0)], null, 0, 'index.php?id=5')
        );
    }

    /**
     * Returns the action for the request "/index.php?id=5".
     *
     * @param Rewrite[] $rewrites
     * @param string|null $location expected target of the redirect
     * @param int $code expected code of the redirect
     * @param string|null $alias request path of a rewrite that was used before
     *
     * @return ActionInterface|null
     * @throws NoSuchEntityException
     */
    private function match(
        array $rewrites,
        ?string $location,
        int $code,
        ?string $alias = null
    ): ?ActionInterface {
        $request = $this->createStub(Http::class);
        $request->method('isGet')->willReturn(true);
        $request->method('getAlias')->willReturn($alias);
        $request->method('getPathInfo')->willReturn('/');
        $request->method('getRequestUri')->willReturn('/index.php?id=5');

        $rewritesResource = $this->createStub(Rewrites::class);
        $rewritesResource->method('getByRequestPaths')->willReturn($rewrites);

        $usageRecorder = $this->createMock(UsageRecorder::class);
        $usageRecorder->expects($this->exactly($location === null ? 0 : 1))->method('record');

        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn('1');

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStore')->willReturn($store);

        $actionFactory = $this->createStub(ActionFactory::class);
        $actionFactory->method('create')->willReturnMap(
            [
                [Redirect::class, $this->createStub(Redirect::class)],
                [Forward::class, $this->createStub(Forward::class)]
            ]
        );

        $response = $this->createMock(Response::class);
        $response->expects($this->exactly($location === null ? 0 : 1))->method('setRedirect')->with($location, $code);

        $url = $this->createStub(UrlInterface::class);
        $url->method('getUrl')->willReturnCallback(
            static fn (?string $path, array $parameters): string => 'https://shop/' . implode('', $parameters)
        );

        $router = new Router(
            new RequestPaths(),
            $rewritesResource,
            $usageRecorder,
            $storeHelper,
            new Variables(),
            $actionFactory,
            $response,
            $url
        );

        return $router->match($request);
    }
}
