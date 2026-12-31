<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerEvents\Test\Unit\Model;

use Exception;
use Infrangible\CustomerEvents\Model\Collector;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Tests collecting the customers of a request.
 */
class CollectorTest extends TestCase
{
    /**
     * @var string[]
     */
    private array $events = [];

    /**
     * Every customer has one event at the end of the request.
     *
     * @return void
     * @throws Exception
     */
    public function testOneEventPerCustomer(): void
    {
        $collector = $this->createCollector($this->createEventManager());

        $collector->start();
        $collector->addCreated(1);
        $collector->addUpdated(1);
        $collector->addUpdated(2);
        $collector->addUpdated(2);
        $collector->addUpdated(3);
        $collector->addDeleted(3, $this->createStub(CustomerInterface::class));
        $collector->addUpdated(0);

        $this->assertSame([], $this->events);

        $collector->finish();
        $collector->finish();

        $this->assertSame(
            ['infrangible_customer_created 1', 'infrangible_customer_updated 2', 'infrangible_customer_deleted 3'],
            $this->events
        );
    }

    /**
     * Without a request, the event is dispatched immediately.
     *
     * @return void
     * @throws Exception
     */
    public function testWithoutRequest(): void
    {
        $collector = $this->createCollector($this->createEventManager());

        $collector->addCreated(1);
        $collector->addUpdated(1);

        $this->assertSame(['infrangible_customer_created 1', 'infrangible_customer_updated 1'], $this->events);
    }

    /**
     * An error of an observer does not stop the events of the other customers.
     *
     * @return void
     * @throws Exception
     */
    public function testError(): void
    {
        $eventManager = $this->createMock(ManagerInterface::class);
        $eventManager->expects($this->exactly(2))->method('dispatch')->willThrowException(
            new RuntimeException('No connection')
        );

        $collector = $this->createCollector($eventManager);

        $collector->start();
        $collector->addUpdated(1);
        $collector->addUpdated(2);
        $collector->finish();
    }

    /**
     * An observer that saves the customer again causes no further event.
     *
     * @return void
     * @throws Exception
     */
    public function testSaveInObserver(): void
    {
        $collector = null;

        $eventManager = $this->createMock(ManagerInterface::class);
        $eventManager->expects($this->once())->method('dispatch')->willReturnCallback(
            static function () use (&$collector): void {
                if ($collector instanceof Collector) {
                    $collector->addUpdated(1);
                }
            }
        );

        $collector = $this->createCollector($eventManager);

        $collector->addUpdated(1);
    }

    /**
     * Creates an event manager that records the events.
     *
     * @return ManagerInterface
     */
    private function createEventManager(): ManagerInterface
    {
        $eventManager = $this->createStub(ManagerInterface::class);
        $eventManager->method('dispatch')->willReturnCallback(
            function (string $event, array $data): void {
                $this->events[] = sprintf('%s %d', $event, $data[ 'customer_id' ]);
            }
        );

        return $eventManager;
    }

    /**
     * Creates the collector.
     *
     * @param ManagerInterface $eventManager
     *
     * @return Collector
     * @throws Exception
     */
    private function createCollector(ManagerInterface $eventManager): Collector
    {
        $customerRepository = $this->createStub(CustomerRepositoryInterface::class);
        $customerRepository->method('getById')->willReturn($this->createStub(CustomerInterface::class));

        return new Collector(
            $eventManager,
            $customerRepository,
            $this->createStub(CustomerRegistry::class),
            $this->createStub(LoggerInterface::class)
        );
    }
}
