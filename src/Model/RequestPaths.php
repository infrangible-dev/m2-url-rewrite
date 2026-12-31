<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Model;

/**
 * Finds the request paths of rewrites that fit to a request.
 */
class RequestPaths
{
    /** The length of the column in the table of Magento. */
    private const MAXIMUM_LENGTH = 255;

    /**
     * Returns the request paths with the query string, the most exact one first.
     *
     * Magento removes "index.php" from the path, but the addresses of an old shop can contain it.
     *
     * @param string $pathInfo
     * @param string $requestUri
     *
     * @return string[]
     */
    public function getPathsWithQuery(string $pathInfo, string $requestUri): array
    {
        [$uriPath, $query] = explode('?', $requestUri, 2) + [1 => ''];

        if ($query === '') {
            return [];
        }

        $paths = [];

        foreach ([$uriPath, $pathInfo] as $path) {
            foreach ([$query, urldecode($query)] as $queryVariant) {
                $paths[] = ltrim($path, '/') . '?' . $queryVariant;
            }
        }

        return $this->clean($paths);
    }

    /**
     * Returns the request paths without query string that Magento accepts: with and without slash at the end.
     *
     * @param string $pathInfo
     *
     * @return string[]
     */
    public function getPaths(string $pathInfo): array
    {
        $path = trim($pathInfo, '/');
        $decodedPath = urldecode($path);

        return $this->clean([$path, $path . '/', $decodedPath, $decodedPath . '/']);
    }

    /**
     * Removes duplicates and paths that are too long or no valid UTF-8.
     *
     * @param string[] $paths
     *
     * @return string[]
     */
    private function clean(array $paths): array
    {
        return array_values(
            array_unique(
                array_filter(
                    $paths,
                    static fn (string $path): bool => mb_check_encoding($path, 'UTF-8') &&
                        mb_strlen($path, 'UTF-8') <= self::MAXIMUM_LENGTH
                )
            )
        );
    }
}
