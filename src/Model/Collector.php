<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerEvents\Model;

use Exception;
use FeWeDev\Base\Variables;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\Event\ManagerInterface;
use Psr\Log\LoggerInterface;
use WeakMap;

/**
 * Collects the changed customers of a request and dispatches one event for each of them.
 */
class Collector
{
    private const EVENT_CREATED = 'infrangible_customer_created';

    private const EVENT_UPDATED = 'infrangible_customer_updated';

    private const EVENT_DELETED = 'infrangible_customer_deleted';

    /** @var bool */
    private bool $isCollecting = false;

    /** @var bool */
    private bool $isDispatching = false;

    /**
     * @var array
     * @phpstan-var array<int, string> event by customer ID
     */
    private array $events = [];

    /**
     * @var array
     * @phpstan-var array<int, CustomerInterface> deleted customers by ID
     */
    private array $deletedCustomers = [];

    /**
     * @var WeakMap
     * @phpstan-var WeakMap<Customer, true> new customers who are not saved yet
     */
    private WeakMap $newCustomers;

    /**
     * @param ManagerInterface $eventManager
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerRegistry $customerRegistry
     * @param Variables $variables
     * @param LoggerInterface $logging
     */
    public function __construct(
        protected ManagerInterface $eventManager,
        protected CustomerRepositoryInterface $customerRepository,
        protected CustomerRegistry $customerRegistry,
        protected Variables $variables,
        protected LoggerInterface $logging
    ) {
        $this->newCustomers = new WeakMap();
    }

    /**
     * Collects the customers from now on, instead of dispatching their events immediately.
     *
     * @return void
     */
    public function start(): void
    {
        $this->isCollecting = true;
    }

    /**
     * Dispatches the events of the collected customers.
     *
     * @return void
     */
    public function finish(): void
    {
        $this->isCollecting = false;

        $this->dispatchEvents();
    }

    /**
     * Notes a new customer who is about to be saved.
     *
     * @param Customer $customer
     *
     * @return void
     */
    public function addNew(Customer $customer): void
    {
        $this->newCustomers[ $customer ] = true;
    }

    /**
     * Adds a customer that was created or changed.
     *
     * @param Customer $customer
     *
     * @return void
     */
    public function addSaved(Customer $customer): void
    {
        $customerId = $this->variables->intValue($customer->getId());

        if (isset($this->newCustomers[ $customer ])) {
            unset($this->newCustomers[ $customer ]);

            $this->add($customerId, self::EVENT_CREATED);
        } else {
            $this->addUpdated($customerId);
        }
    }

    /**
     * Adds a changed customer. A customer that was created or deleted in the same request stays so.
     *
     * @param int $customerId
     *
     * @return void
     */
    public function addUpdated(int $customerId): void
    {
        $this->add($customerId, $this->events[ $customerId ] ?? self::EVENT_UPDATED);
    }

    /**
     * Adds a deleted customer.
     *
     * @param int $customerId
     * @param CustomerInterface $customer
     *
     * @return void
     */
    public function addDeleted(int $customerId, CustomerInterface $customer): void
    {
        $this->deletedCustomers[ $customerId ] = $customer;

        $this->add($customerId, self::EVENT_DELETED);
    }

    /**
     * Adds the event of a customer. Changes by the observers of the events are ignored, they would never end.
     *
     * @param int $customerId
     * @param string $event
     *
     * @return void
     */
    private function add(int $customerId, string $event): void
    {
        if ($customerId === 0 || $this->isDispatching) {
            return;
        }

        $this->events[ $customerId ] = $event;

        if (! $this->isCollecting) {
            $this->dispatchEvents();
        }
    }

    /**
     * Dispatches the events. An error is only logged, because the customers are already saved.
     *
     * @return void
     */
    private function dispatchEvents(): void
    {
        $this->isDispatching = true;

        foreach ($this->events as $customerId => $event) {
            try {
                $this->eventManager->dispatch(
                    $event,
                    ['customer_id' => $customerId, 'customer' => $this->getCustomer($customerId)]
                );
            } catch (Exception $exception) {
                $this->logging->error(
                    sprintf(
                        'Could not process the event: %s of the customer with ID: %d because: %s',
                        $event,
                        $customerId,
                        $exception->getMessage()
                    ),
                    ['exception' => $exception]
                );
            }
        }

        $this->events = [];
        $this->deletedCustomers = [];
        $this->isDispatching = false;
    }

    /**
     * Returns a customer as it is stored, or as it was before it was deleted.
     *
     * @param int $customerId
     *
     * @return CustomerInterface
     * @throws Exception
     */
    private function getCustomer(int $customerId): CustomerInterface
    {
        if (array_key_exists($customerId, $this->deletedCustomers)) {
            return $this->deletedCustomers[ $customerId ];
        }

        // the registry can contain the customer without the last changes
        $this->customerRegistry->remove($customerId);

        return $this->customerRepository->getById($customerId);
    }
}
