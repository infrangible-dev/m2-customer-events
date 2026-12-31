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
 * Notes new customers, because Magento no longer knows it after saving them.
 */
class CustomerSaveBefore implements ObserverInterface
{
    /**
     * @param Collector $collector
     */
    public function __construct(protected Collector $collector)
    {
    }

    /**
     * Notes the customer.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $customer = $observer->getData('customer');

        if ($customer instanceof Customer && $customer->isObjectNew()) {
            $this->collector->addNew($customer);
        }
    }
}
