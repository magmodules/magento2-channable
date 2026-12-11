<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Order\Process;

use Magento\Framework\DB\Transaction;
use Magento\Framework\Event\ManagerInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Config as OrderConfig;
use Magento\Sales\Model\Order\Email\Sender\InvoiceSender;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Service\InvoiceService;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Service\Order\Process\CreateInvoice;
use Magmodules\Channable\Service\Order\Process\OrderCommentHistory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The invoice itself is always created; only the e-mail is conditional. These tests pin which of
 * the two switches (the setting, the per-channel exclusion) keeps the e-mail back.
 */
class CreateInvoiceTest extends TestCase
{
    private const STORE_ID = 1;

    /** @var InvoiceSender&MockObject */
    private $invoiceSender;

    /** @var Transaction&MockObject */
    private $transaction;

    public function testSendsTheInvoiceEmailWhenEnabledAndAllowed(): void
    {
        $createInvoice = $this->createService(sendInvoiceEmail: true);

        $this->invoiceSender->expects(self::once())->method('send');
        $this->transaction->expects(self::once())->method('save');

        $createInvoice->execute($this->order());
    }

    public function testKeepsTheInvoiceEmailBackForAnExcludedChannel(): void
    {
        $createInvoice = $this->createService(sendInvoiceEmail: true);

        $this->invoiceSender->expects(self::never())->method('send');
        $this->transaction->expects(self::once())->method('save');

        $createInvoice->execute($this->order(), false);
    }

    public function testDoesNotSendTheInvoiceEmailWhenTheSettingIsOff(): void
    {
        $createInvoice = $this->createService(sendInvoiceEmail: false);

        $this->invoiceSender->expects(self::never())->method('send');
        $this->transaction->expects(self::once())->method('save');

        $createInvoice->execute($this->order());
    }

    private function createService(bool $sendInvoiceEmail): CreateInvoice
    {
        $invoice = $this->createMock(Invoice::class);
        $invoice->method('getStoreId')->willReturn(self::STORE_ID);
        $invoice->method('getEmailSent')->willReturn(null);

        $invoiceService = $this->createMock(InvoiceService::class);
        $invoiceService->method('prepareInvoice')->willReturn($invoice);

        $this->transaction = $this->createMock(Transaction::class);
        $this->transaction->method('addObject')->willReturnSelf();

        $this->invoiceSender = $this->createMock(InvoiceSender::class);

        $config = $this->createMock(ConfigProvider::class);
        $config->method('sendInvoiceEmailOnImport')->willReturn($sendInvoiceEmail);
        $config->method('updateOrderStatusAfterImport')->willReturn(false);

        $orderConfig = $this->createMock(OrderConfig::class);
        $orderConfig->method('getStateDefaultStatus')->willReturn(Order::STATE_PROCESSING);

        return new CreateInvoice(
            $invoiceService,
            $this->transaction,
            $this->invoiceSender,
            $this->createMock(OrderCommentHistory::class),
            $config,
            $orderConfig,
            $this->createMock(ManagerInterface::class)
        );
    }

    /**
     * @return Order&MockObject
     */
    private function order()
    {
        $order = $this->createMock(Order::class);
        $order->method('canInvoice')->willReturn(true);
        $order->method('getStoreId')->willReturn(self::STORE_ID);
        $order->method('setState')->willReturnSelf();
        $order->method('setStatus')->willReturnSelf();

        return $order;
    }
}
