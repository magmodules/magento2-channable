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
 * "Re-process" in the returns grid exists for one case: a return that arrived before its order was
 * imported, so it was stored without a Magento order. Re-processing has to look the order up by
 * increment ID and link it, otherwise no credit memo can ever be created for that return.
 */
class MassProcessTest extends TestCase
{
    private const INCREMENT_ID = '000000123';

    /**
     * @var ReturnsRepository&MockObject
     */
    private $returnsRepository;

    /**
     * @var ManagerInterface&MockObject
     */
    private $messageManager;

    /**
     * @var AdapterInterface&MockObject
     */
    private $connection;

    protected function setUp(): void
    {
        $this->returnsRepository = $this->createMock(ReturnsRepository::class);
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->connection = $this->createMock(AdapterInterface::class);
    }

    public function testLinksReturnToOrderThatHasSinceBeenImported(): void
    {
        $this->orderLookupReturns('42');
        $return = $this->createReturn(self::INCREMENT_ID, null);

        $return->expects(self::once())->method('setMagentoOrderId')->with(42);
        $this->returnsRepository->expects(self::once())->method('save')->with($return);
        $this->messageManager->expects(self::once())->method('addSuccessMessage');
        $this->messageManager->expects(self::never())->method('addErrorMessage');

        $this->createController([$return])->execute();
    }

    /**
     * The order may still not be in Magento. The return must then stay as it is, so a later
     * re-process can still link it, and the rest of the selection must still be processed.
     */
    public function testLeavesReturnUnlinkedWhileOrderIsStillMissing(): void
    {
        $this->orderLookupReturns(false);
        $missing = $this->createReturn(self::INCREMENT_ID, null);
        $missing->expects(self::never())->method('setMagentoOrderId');

        $this->returnsRepository->expects(self::never())->method('save');
        $this->messageManager->expects(self::once())->method('addSuccessMessage');
        $this->messageManager->expects(self::never())->method('addErrorMessage');

        $this->createController([$missing])->execute();
    }

    public function testDoesNotLookUpReturnsThatAreAlreadyLinked(): void
    {
        $this->connection->expects(self::never())->method('fetchOne');
        $linked = $this->createReturn(self::INCREMENT_ID, 7);
        $linked->expects(self::never())->method('setMagentoOrderId');
        $withoutIncrementId = $this->createReturn('', null);
        $withoutIncrementId->expects(self::never())->method('setMagentoOrderId');

        $this->returnsRepository->expects(self::never())->method('save');
        $this->messageManager->expects(self::once())->method('addSuccessMessage');

        $this->createController([$linked, $withoutIncrementId])->execute();
    }

    /**
     * @param string|false $entityId what the sales_order lookup returns
     */
    private function orderLookupReturns($entityId): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $this->connection->method('select')->willReturn($select);
        $this->connection->method('fetchOne')
            ->with($select, [':increment_id' => self::INCREMENT_ID])
            ->willReturn($entityId);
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
        $request->method('getParam')->willReturnMap([['selected', null, ['1']]]);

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

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($this->connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $importReturn = new ImportReturn(
            $this->createMock(CreateCreditmemo::class),
            $resource,
            $this->returnsRepository,
            $this->createMock(ArrayManager::class),
            $this->createMock(ConfigProvider::class),
            $this->createMock(LogRepository::class)
        );

        return new MassProcess(
            $context,
            $this->createMock(Filter::class),
            $this->returnsRepository,
            $collectionFactory,
            $importReturn,
            $this->createMock(RedirectInterface::class)
        );
    }
}
