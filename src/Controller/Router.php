<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Controller;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\UrlRewrite\Model\RequestPaths;
use Infrangible\UrlRewrite\Model\ResourceModel\Rewrites;
use Infrangible\UrlRewrite\Model\Rewrite;
use Infrangible\UrlRewrite\Model\UsageRecorder;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\Action\Redirect;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as Response;
use Magento\Framework\App\RouterInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;

/**
 * Finds the rewrites whose request path contains a query string, which Magento ignores.
 */
class Router implements RouterInterface
{
    /**
     * @param RequestPaths $requestPaths
     * @param Rewrites $rewritesResource
     * @param UsageRecorder $usageRecorder
     * @param Stores $storeHelper
     * @param Variables $variables
     * @param ActionFactory $actionFactory
     * @param Response $response
     * @param UrlInterface $url
     */
    public function __construct(
        protected RequestPaths $requestPaths,
        protected Rewrites $rewritesResource,
        protected UsageRecorder $usageRecorder,
        protected Stores $storeHelper,
        protected Variables $variables,
        protected ActionFactory $actionFactory,
        protected Response $response,
        protected UrlInterface $url
    ) {
    }

    /**
     * Redirects or forwards the request, if a rewrite fits.
     *
     * @param RequestInterface $request
     *
     * @return ActionInterface|null
     * @throws NoSuchEntityException
     */
    public function match(RequestInterface $request): ?ActionInterface
    {
        if (! $request instanceof Http || ! ($request->isGet() || $request->isHead())) {
            return null;
        }

        // after an internal rewrite, the routers are asked again for the same address
        if ($request->getAlias(UrlInterface::REWRITE_REQUEST_PATH_ALIAS) !== null) {
            return null;
        }

        $rewrite = $this->getRewrite(
            $this->requestPaths->getPathsWithQuery(
                $this->variables->stringValueOrDefault($request->getPathInfo()),
                $this->variables->stringValueOrDefault($request->getRequestUri())
            )
        );

        if ($rewrite === null) {
            return null;
        }

        if ($rewrite->redirectType === 0) {
            $request->setAlias(UrlInterface::REWRITE_REQUEST_PATH_ALIAS, $rewrite->requestPath);
            $request->setPathInfo('/' . ltrim($rewrite->targetPath, '/'));

            return $this->actionFactory->create(Forward::class);
        }

        $this->usageRecorder->record($rewrite);

        // without the parameters of the old address, which belong to its path
        $this->response->setRedirect(
            $rewrite->isExternal() ? $rewrite->targetPath :
                $this->url->getUrl('', ['_direct' => ltrim($rewrite->targetPath, '/')]),
            $rewrite->redirectType
        );
        $request->setDispatched();

        return $this->actionFactory->create(Redirect::class);
    }

    /**
     * Returns the rewrite of the first request path that has one.
     *
     * @param string[] $requestPaths
     *
     * @return Rewrite|null
     * @throws NoSuchEntityException
     */
    private function getRewrite(array $requestPaths): ?Rewrite
    {
        if ($requestPaths === []) {
            return null;
        }

        $rewrites = [];

        foreach ($this->rewritesResource->getByRequestPaths(
            $this->variables->intValue($this->storeHelper->getStore()->getId()),
            $requestPaths
        ) as $rewrite) {
            // a rewrite to itself would never end
            if ($rewrite->targetPath !== $rewrite->requestPath) {
                $rewrites[ $rewrite->requestPath ] = $rewrite;
            }
        }

        foreach ($requestPaths as $requestPath) {
            if (array_key_exists($requestPath, $rewrites)) {
                return $rewrites[ $requestPath ];
            }
        }

        // the database also finds paths in other upper and lower case
        return array_values($rewrites)[ 0 ] ?? null;
    }
}
