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
use Magento\Customer\Model\Address;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds the customer of a saved or deleted address.
 */
class AddressCommitAfter implements ObserverInterface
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
        $address = $observer->getData('customer_address');

        if ($address instanceof Address) {
            $this->collector->addUpdated(
                $this->variables->intValue($address->getData('customer_id') ?? $address->getData('parent_id') ?? 0)
            );
        }
    }
}
