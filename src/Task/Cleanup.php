<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\UrlRewrite\Task;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use Infrangible\UrlRewrite\Helper\Data;
use Infrangible\UrlRewrite\Model\ResourceModel\Rewrites;
use Infrangible\UrlRewrite\Model\ResourceModel\Usage;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

/**
 * Deletes the redirects that nobody used for a set time.
 *
 * Runs for all stores (admin store) or for the store of the run. In test mode, it only logs the redirects.
 */
class Cleanup extends Base
{
    private const SECONDS_PER_DAY = 86400;

    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Variables $variables
     * @param Stores $storeHelper
     * @param Data $cleanupHelper
     * @param Rewrites $rewritesResource
     * @param Usage $usageResource
     * @param DateTime $dateTime
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Variables $variables,
        protected Stores $storeHelper,
        protected Data $cleanupHelper,
        protected Rewrites $rewritesResource,
        protected Usage $usageResource,
        protected DateTime $dateTime
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Resets the result of a previous run.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;
    }

    /**
     * Deletes the unused redirects of the stores.
     *
     * @return bool false if the settings of a store are invalid
     * @throws NoSuchEntityException
     */
    protected function runTask(): bool
    {
        $result = true;

        foreach ($this->getStoreIds() as $storeId) {
            $result = $this->processStore($storeId) && $result;
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every store is finished on its own, there is nothing to clean up
    }

    /**
     * Tells whether there was no unused redirect.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }

    /**
     * Returns the IDs of the stores of the run.
     *
     * @return int[]
     * @throws NoSuchEntityException
     */
    private function getStoreIds(): array
    {
        if ($this->getStoreCode() !== 'admin') {
            return [$this->variables->intValue($this->storeHelper->getStore($this->getStoreCode())->getId())];
        }

        return array_map(
            fn (Store $store): int => $this->variables->intValue($store->getId()),
            array_values($this->storeHelper->getStores())
        );
    }

    /**
     * Deletes the unused redirects of a store.
     *
     * @param int $storeId
     *
     * @return bool
     */
    private function processStore(int $storeId): bool
    {
        if (! $this->cleanupHelper->isEnabled($storeId)) {
            $this->logging->debug(sprintf('The cleanup is disabled in the store with ID: %d', $storeId));

            return true;
        }

        $days = $this->cleanupHelper->getDays($storeId);

        if ($days === null) {
            $this->logging->error(
                sprintf(
                    'The cleanup of the store with ID: %d needs at least %d days without use',
                    $storeId,
                    Data::MINIMUM_DAYS
                )
            );

            return false;
        }

        if (! $this->isTest()) {
            $this->usageResource->addNewRedirects($storeId, (string)$this->dateTime->gmtDate());
        }

        $rewrites = $this->rewritesResource->getUnused(
            $storeId,
            (string)$this->dateTime->gmtDate(null, $this->dateTime->gmtTimestamp() - $days * self::SECONDS_PER_DAY),
            $this->cleanupHelper->getLimit($storeId)
        );

        if (! $this->isTest()) {
            $this->rewritesResource->delete($rewrites);
        }

        foreach ($rewrites as $rewrite) {
            $this->emptyRun = false;

            // with all values, so that the redirect can be created again
            $this->logging->info(
                sprintf(
                    '%s the redirect (%d) in the store with ID: %d from: %s to: %s',
                    $this->isTest() ? 'Would delete' : 'Deleted',
                    $rewrite->redirectType,
                    $storeId,
                    $rewrite->requestPath,
                    $rewrite->targetPath
                )
            );
        }

        return true;
    }
}
