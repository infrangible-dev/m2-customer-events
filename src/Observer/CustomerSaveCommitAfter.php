<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerEvents\Observer;

use Infrangible\CustomerEvents\Model\Collector;
use Magento\Customer\Model\Customer;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds a saved customer.
 */
class CustomerSaveCommitAfter implements ObserverInterface
{
    /**
     * @param Collector $collector
     */
    public function __construct(protected Collector $collector)
    {
    }

    /**
     * Adds the customer.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $customer = $observer->getData('customer');

        if ($customer instanceof Customer) {
            $this->collector->addSaved($customer);
        }
    }
}
