<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Helper;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Stores;

/**
 * Settings of the cleanup.
 */
class Data
{
    /** Fewer days are not accepted, since deleted redirects cannot be restored. */
    public const MINIMUM_DAYS = 30;

    private const DEFAULT_LIMIT = 1000;

    private const CONFIG_PATH = 'infrangible_urlrewrite/cleanup/';

    /**
     * @param Stores $storeHelper
     * @param Variables $variables
     */
    public function __construct(protected Stores $storeHelper, protected Variables $variables)
    {
    }

    /**
     * Tells whether unused redirects are deleted in the store.
     *
     * @param int $storeId
     *
     * @return bool
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'enabled', false, $storeId);
    }

    /**
     * Returns the number of days without use, or null without a valid number.
     *
     * @param int $storeId
     *
     * @return int|null
     */
    public function getDays(int $storeId): ?int
    {
        $days = $this->getValue('days', $storeId);

        return ctype_digit($days) && (int)$days >= self::MINIMUM_DAYS ? (int)$days : null;
    }

    /**
     * Returns the highest number of redirects per run and store.
     *
     * @param int $storeId
     *
     * @return int
     */
    public function getLimit(int $storeId): int
    {
        $limit = $this->getValue('limit', $storeId);

        return ctype_digit($limit) && (int)$limit > 0 ? (int)$limit : self::DEFAULT_LIMIT;
    }

    /**
     * Returns a setting as string.
     *
     * @param string $field
     * @param int $storeId
     *
     * @return string
     */
    private function getValue(string $field, int $storeId): string
    {
        return trim(
            $this->variables->stringValueOrDefault(
                $this->storeHelper->getStoreConfig(self::CONFIG_PATH . $field, '', false, $storeId)
            )
        );
    }
}
