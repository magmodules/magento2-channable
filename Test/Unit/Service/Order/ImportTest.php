<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Order;

use Magento\CatalogInventory\Observer\ItemsForReindex;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\QuoteManagement;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Api\Log\RepositoryInterface as LoggerRepository;
use Magmodules\Channable\Api\Order\RepositoryInterface as ChannableOrderRepository;
use Magmodules\Channable\Exceptions\CouldNotImportOrder;
use Magmodules\Channable\Model\Order\DataModel;
use Magmodules\Channable\Service\Order\Currency\Converter as CurrencyConverter;
use Magmodules\Channable\Service\Order\Import;
use Magmodules\Channable\Service\Order\Items;
use Magmodules\Channable\Service\Order\Process;
use Magmodules\Channable\Service\Order\Quote;
use Magmodules\Channable\Service\Order\Shipping;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Channable offers an order again whenever it gets an error back, also when the order was in fact
 * placed. The import has to hand back the order it already made instead of placing a second one,
 * and has to import again when that order no longer exists.
 */
class ImportTest extends TestCase
{
    private const MAGENTO_ORDER_ID = 42;
    private const IMPORT_STARTED = 'the import started';

    /** @var OrderRepositoryInterface&MockObject */
    private $orderRepository;

    /** @var StoreManagerInterface&MockObject */
    private $storeManager;

    /** @var Quote\Create&MockObject */
    private $createQuote;

    protected function setUp(): void
    {
        $this->orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->createQuote = $this->createMock(Quote\Create::class);
    }

    public function testReturnsTheOrderThatWasAlreadyImported(): void
    {
        $existing = $this->createMock(OrderInterface::class);
        $this->orderRepository->expects(self::once())->method('get')
            ->with(self::MAGENTO_ORDER_ID)->willReturn($existing);

        $this->storeManager->expects(self::never())->method('getStore');
        $this->createQuote->expects(self::never())->method('createCustomerQuote');

        self::assertSame($existing, $this->createImport()->execute($this->channableOrder(self::MAGENTO_ORDER_ID)));
    }

    public function testImportsAgainWhenTheImportedOrderNoLongerExists(): void
    {
        $this->orderRepository->method('get')
            ->willThrowException(new NoSuchEntityException(__('The entity that was requested doesn\'t exist.')));
        $this->importStopsWhenItStarts();

        $this->expectException(CouldNotImportOrder::class);
        $this->expectExceptionMessage(self::IMPORT_STARTED);

        $this->createImport()->execute($this->channableOrder(self::MAGENTO_ORDER_ID));
    }

    public function testImportsAnOrderThatWasNotImportedBefore(): void
    {
        $this->orderRepository->expects(self::never())->method('get');
        $this->importStopsWhenItStarts();

        $this->expectException(CouldNotImportOrder::class);
        $this->expectExceptionMessage(self::IMPORT_STARTED);

        $this->createImport()->execute($this->channableOrder(0));
    }

    /**
     * The store lookup is the first thing the import does. Letting it fail there shows the import
     * was started without having to build a whole quote.
     */
    private function importStopsWhenItStarts(): void
    {
        $this->storeManager->expects(self::once())->method('getStore')
            ->willThrowException(new \RuntimeException(self::IMPORT_STARTED));
    }

    /**
     * @return DataModel&MockObject
     */
    private function channableOrder(int $magentoOrderId)
    {
        $channableOrder = $this->createMock(DataModel::class);
        $channableOrder->method('getMagentoOrderId')->willReturn($magentoOrderId);
        $channableOrder->method('getAttempts')->willReturn(0);
        $channableOrder->method('getData')->willReturn([
            'store_id' => 1,
            'channable_id' => 1001,
            'channel_id' => 'TEST-1001',
            'channel_name' => 'bol',
            'order_status' => 'new',
            'price' => ['currency' => 'EUR'],
        ]);

        return $channableOrder;
    }

    private function createImport(): Import
    {
        return new Import(
            $this->createMock(ConfigProvider::class),
            $this->storeManager,
            $this->createMock(QuoteManagement::class),
            $this->orderRepository,
            $this->createMock(CheckoutSession::class),
            $this->createMock(ItemsForReindex::class),
            $this->createMock(Items\Add::class),
            $this->createQuote,
            $this->createMock(Shipping\CalculatePrice::class),
            $this->createMock(Shipping\SetShippingMethod::class),
            $this->createMock(Shipping\GetDescription::class),
            $this->createMock(Process\SendOrderEmail::class),
            $this->createMock(Process\EmailChannelFilter::class),
            $this->createMock(Process\CreateInvoice::class),
            $this->createMock(Process\CreateShipment::class),
            $this->createMock(Process\AddPaymentData::class),
            $this->createMock(Process\GetCustomIncrementId::class),
            $this->createMock(ChannableOrderRepository::class),
            $this->createMock(CartRepositoryInterface::class),
            $this->createMock(ManagerInterface::class),
            $this->createMock(LoggerRepository::class),
            $this->createMock(CurrencyConverter::class),
            $this->createMock(SearchCriteriaBuilder::class)
        );
    }
}
