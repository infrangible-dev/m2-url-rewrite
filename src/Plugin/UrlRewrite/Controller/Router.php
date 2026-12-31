<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Plugin\UrlRewrite\Controller;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;
use Infrangible\UrlRewrite\Model\RequestPaths;
use Infrangible\UrlRewrite\Model\ResourceModel\Rewrites;
use Infrangible\UrlRewrite\Model\UsageRecorder;
use Magento\Framework\App\Action\Redirect;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\UrlRewrite\Controller\Router as Subject;

/**
 * Records the use of the redirects of Magento.
 */
class Router
{
    /**
     * @param RequestPaths $requestPaths
     * @param Rewrites $rewritesResource
     * @param UsageRecorder $usageRecorder
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(
        protected RequestPaths $requestPaths,
        protected Rewrites $rewritesResource,
        protected UsageRecorder $usageRecorder,
        protected Stores $storeHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Records the redirect, if Magento redirects the request. Other requests need no additional query.
     *
     * @param Subject $subject
     * @param ActionInterface|null $result
     * @param RequestInterface $request
     *
     * @return ActionInterface|null
     * @throws NoSuchEntityException
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterMatch(Subject $subject, ?ActionInterface $result, RequestInterface $request): ?ActionInterface
    {
        if ($result instanceof Redirect && $request instanceof Http) {
            $rewrites = $this->rewritesResource->getByRequestPaths(
                $this->variables->intValue($this->storeHelper->getStore()->getId()),
                $this->requestPaths->getPaths($this->variables->stringValueOrDefault($request->getPathInfo()))
            );

            foreach ($rewrites as $rewrite) {
                if ($rewrite->redirectType > 0) {
                    $this->usageRecorder->record($rewrite);
                }
            }
        }

        return $result;
    }
}
