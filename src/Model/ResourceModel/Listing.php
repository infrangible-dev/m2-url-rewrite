<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Model\ResourceModel;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * The rewrites of the list in the admin with the time of their last use.
 */
class Listing extends SearchResult
{
    /**
     * Adds the usage.
     *
     * @return $this
     */
    protected function _initSelect(): static
    {
        parent::_initSelect();

        $this->getSelect()->joinLeft(
            ['redirect_usage' => $this->getTable(Usage::TABLE)],
            'redirect_usage.rewrite_id = main_table.url_rewrite_id',
            ['used_at']
        );

        return $this;
    }
}
