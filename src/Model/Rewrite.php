<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Model;

/**
 * A rewrite of Magento.
 */
class Rewrite
{
    /**
     * @param int $id
     * @param string $requestPath
     * @param string $targetPath
     * @param int $redirectType 301, 302 or 0 for an internal rewrite
     */
    public function __construct(
        public readonly int $id,
        public readonly string $requestPath,
        public readonly string $targetPath,
        public readonly int $redirectType
    ) {
    }

    /**
     * Tells whether the target is an address of another website or a complete address.
     *
     * @return bool
     */
    public function isExternal(): bool
    {
        return preg_match('#^https?://#i', $this->targetPath) === 1;
    }
}
