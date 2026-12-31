<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerEvents\Observer;

use FeWeDev\Base\Variables;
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
     * @param Variables $variables
     */
    public function __construct(protected Collector $collector, protected Variables $variables)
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

        if (! $customer instanceof Customer) {
            return;
        }

        $customerId = $this->variables->intValue($customer->getId());

        if ($customer->isObjectNew()) {
            $this->collector->addCreated($customerId);
        } else {
            $this->collector->addUpdated($customerId);
        }
    }
}
