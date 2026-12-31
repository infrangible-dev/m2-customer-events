<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerEvents\Plugin\Framework\App;

use Closure;
use Infrangible\CustomerEvents\Model\Collector;
use Magento\Framework\App\FrontControllerInterface as MagentoFrontController;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Dispatches the events of the customers at the end of a request.
 */
class FrontControllerInterface
{
    /**
     * @param Collector $collector
     */
    public function __construct(protected Collector $collector)
    {
    }

    /**
     * Collects the customers during the request. An error does not undo saved customers, so their events are kept.
     *
     * @param MagentoFrontController $subject
     * @param Closure $proceed
     * @param RequestInterface $request
     *
     * @return ResponseInterface|ResultInterface
     * @noinspection PhpUnusedParameterInspection
     */
    public function aroundDispatch(
        MagentoFrontController $subject,
        Closure $proceed,
        RequestInterface $request
    ): ResponseInterface|ResultInterface {
        $this->collector->start();

        try {
            return $proceed($request);
        } finally {
            $this->collector->finish();
        }
    }
}
