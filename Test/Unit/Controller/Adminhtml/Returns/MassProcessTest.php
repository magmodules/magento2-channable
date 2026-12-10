<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Controller\Adminhtml\Returns;

use ArrayIterator;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Ui\Component\MassAction\Filter;
use Magmodules\Channable\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Channable\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Channable\Api\Returns\Data\DataInterface;
use Magmodules\Channable\Api\Returns\RepositoryInterface as ReturnsRepository;
use Magmodules\Channable\Controller\Adminhtml\Returns\MassProcess;
use Magmodules\Channable\Model\Returns\Collection as ReturnsCollection;
use Magmodules\Channable\Model\Returns\CollectionFactory;
use Magmodules\Channable\Service\Returns\CreateCreditmemo;
use Magmodules\Channable\Service\Returns\ImportReturn;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Re-process is for a return that came in before its order was imported: it has no Magento order
 * yet, and without one no credit memo can be made for it. The controller runs against the real
 * ImportReturn on purpose, so a lookup method that is renamed or removed fails here.
 */
class MassProcessTest extends TestCase
{
    /** @var ReturnsRepository&MockObject */
    private $returnsRepository;

    /** @var ManagerInterface&MockObject */
    private $messageManager;

    /** @var array<string, string|false> increment ID => what the sales_order lookup returns */
    private array $orders = [];

    protected function setUp(): void
    {
        $this->returnsRepository = $this->createMock(ReturnsRepository::class);
        $this->messageManager = $this->createMock(ManagerInterface::class);
    }

    public function testLinksTheReturnOnceItsOrderIsInMagento(): void
    {
        $this->orders = ['000000123' => '42'];
        $return = $this->createReturn('000000123', null);

        $return->expects(self::once())->method('setMagentoOrderId')->with(42);
        $this->returnsRepository->expects(self::once())->method('save')->with($return);
        $this->messageManager->expects(self::once())->method('addSuccessMessage')
            ->with(self::callback(fn ($message) => (string)$message === '1 return(s) linked to the Magento order.'));
        $this->messageManager->expects(self::never())->method('addNoticeMessage');
        $this->messageManager->expects(self::never())->method('addErrorMessage');

        $this->createController([$return])->execute();
    }

    public function testLeavesTheReturnAloneWhileItsOrderIsMissingAndSaysSo(): void
    {
        $this->orders = ['000000123' => '42', '000000999' => false];
        $found = $this->createReturn('000000123', null);
        $missing = $this->createReturn('000000999', null);

        $found->expects(self::once())->method('setMagentoOrderId')->with(42);
        $missing->expects(self::never())->method('setMagentoOrderId');
        $this->returnsRepository->expects(self::once())->method('save')->with($found);
        $this->messageManager->expects(self::once())->method('addSuccessMessage');
        $this->messageManager->expects(self::once())->method('addNoticeMessage')->with(
            self::callback(
                fn ($message) => (string)$message === '1 return(s) not linked: the order is not in Magento yet.'
            )
        );
        $this->messageManager->expects(self::never())->method('addErrorMessage');

        $this->createController([$missing, $found])->execute();
    }

    public function testDoesNotClaimSuccessWhenNothingNeededLinking(): void
    {
        $linked = $this->createReturn('000000123', 7);
        $withoutIncrementId = $this->createReturn('', null);

        $linked->expects(self::never())->method('setMagentoOrderId');
        $withoutIncrementId->expects(self::never())->method('setMagentoOrderId');
        $this->returnsRepository->expects(self::never())->method('save');
        $this->messageManager->expects(self::never())->method('addSuccessMessage');
        $this->messageManager->expects(self::once())->method('addNoticeMessage');

        $this->createController([$linked, $withoutIncrementId])->execute();
    }

    public function testReportsAnErrorInsteadOfBreakingThePage(): void
    {
        $this->orders = ['000000123' => '42'];
        $return = $this->createReturn('000000123', null);
        $return->method('setMagentoOrderId')->willThrowException(new \TypeError('boom'));

        $this->messageManager->expects(self::never())->method('addSuccessMessage');
        $this->messageManager->expects(self::once())->method('addErrorMessage')->with('boom');

        $this->createController([$return])->execute();
    }

    /**
     * @return DataInterface&MockObject
     */
    private function createReturn(string $incrementId, ?int $magentoOrderId): DataInterface
    {
        $return = $this->createMock(DataInterface::class);
        $return->method('getMagentoIncrementId')->willReturn($incrementId);
        $return->method('getMagentoOrderId')->willReturn($magentoOrderId);

        return $return;
    }

    /**
     * @param DataInterface[] $returns
     */
    private function createController(array $returns): MassProcess
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturn(['1']);

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->method('create')->willReturn($redirect);

        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getMessageManager')->willReturn($this->messageManager);
        $context->method('getResultFactory')->willReturn($resultFactory);

        $collection = $this->createMock(ReturnsCollection::class);
        $collection->method('addFieldToFilter')->willReturnSelf();
        $collection->method('getIterator')->willReturn(new ArrayIterator($returns));
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        return new MassProcess(
            $context,
            $this->createMock(Filter::class),
            $this->returnsRepository,
            $collectionFactory,
            $this->createImportReturn(),
            $this->createMock(RedirectInterface::class)
        );
    }

    private function createImportReturn(): ImportReturn
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchOne')->willReturnCallback(
            fn ($select, array $bind) => $this->orders[$bind[':increment_id']] ?? false
        );

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        return new ImportReturn(
            $this->createMock(CreateCreditmemo::class),
            $resource,
            $this->returnsRepository,
            $this->createMock(ArrayManager::class),
            $this->createMock(ConfigProvider::class),
            $this->createMock(LogRepository::class)
        );
    }
}
