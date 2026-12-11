<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Controller\Adminhtml\Returns;

use Magento\Backend\App\Action;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use Magmodules\Channable\Api\Returns\RepositoryInterface as ReturnsRepository;
use Magmodules\Channable\Model\Returns\Collection as ReturnsCollection;
use Magmodules\Channable\Model\Returns\CollectionFactory;
use Magmodules\Channable\Service\Returns\ImportReturn;
use Magmodules\Channable\Api\Returns\Data\DataInterface;

class MassProcess extends Action
{

    /**
     * Authorization level
     */
    const ADMIN_RESOURCE = 'Magmodules_Channable::returns_process';

    private const LINKED = 'linked';
    private const ORDER_MISSING = 'order_missing';

    /**
     * @var ReturnsRepository
     */
    private $returnsRepository;
    /**
     * @var RedirectInterface
     */
    private $redirect;
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;
    /**
     * @var ImportReturn
     */
    private $importReturn;
    /**
     * @var Filter
     */
    private $filter;

    /**
     * @param Action\Context $context
     * @param Filter $filter
     * @param ReturnsRepository $returnsRepository
     * @param CollectionFactory $collectionFactory
     * @param RedirectInterface $redirect
     */
    public function __construct(
        Action\Context $context,
        Filter $filter,
        ReturnsRepository $returnsRepository,
        CollectionFactory $collectionFactory,
        ImportReturn $importReturn,
        RedirectInterface $redirect
    ) {
        parent::__construct($context);
        $this->redirect = $redirect;
        $this->filter = $filter;
        $this->importReturn = $importReturn;
        $this->returnsRepository = $returnsRepository;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @return Redirect
     */
    public function execute(): Redirect
    {
        try {
            $linked = 0;
            $orderMissing = 0;
            foreach ($this->getCollection() as $return) {
                $result = $this->process($return);
                $linked += (int)($result === self::LINKED);
                $orderMissing += (int)($result === self::ORDER_MISSING);
            }
            $this->addResultMessages($linked, $orderMissing);
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        return $resultRedirect->setPath(
            $this->redirect->getRefererUrl()
        );
    }

    /**
     * Get selected collection
     *
     * @return ReturnsCollection $collection
     * @throws LocalizedException
     */
    private function getCollection(): ReturnsCollection
    {
        if ($selected = $this->getRequest()->getParam('selected')) {
            $collection = $this->collectionFactory->create()
                ->addFieldToFilter(
                    'entity_id',
                    ['in' => $selected]
                );
        } else {
            /** @var ReturnsCollection $collection */
            $collection = $this->filter->getCollection(
                $this->collectionFactory->create()
            );
        }

        return $collection;
    }

    /**
     * Link a return that came in before its order to that order, once the order is in Magento
     *
     * @param DataInterface $return
     * @return string|null one of the result constants, null when the return needs no linking
     * @throws LocalizedException
     */
    private function process(DataInterface $return): ?string
    {
        $incrementId = $return->getMagentoIncrementId();
        if (!$incrementId || $return->getMagentoOrderId()) {
            return null;
        }

        $orderId = $this->importReturn->getOrderEntityIdByIncrementId($incrementId);
        if ($orderId === null) {
            return self::ORDER_MISSING;
        }

        $return->setMagentoOrderId($orderId);
        $this->returnsRepository->save($return);

        return self::LINKED;
    }

    /**
     * Tell the admin what the action did, instead of reporting success regardless of the outcome
     *
     * @param int $linked
     * @param int $orderMissing
     * @return void
     */
    private function addResultMessages(int $linked, int $orderMissing): void
    {
        if ($linked > 0) {
            $this->messageManager->addSuccessMessage(
                __('%1 return(s) linked to the Magento order.', $linked)
            );
        }

        if ($orderMissing > 0) {
            $this->messageManager->addNoticeMessage(
                __('%1 return(s) not linked: the order is not in Magento yet.', $orderMissing)
            );
        }

        if ($linked === 0 && $orderMissing === 0) {
            $this->messageManager->addNoticeMessage(
                __('The selected returns are already linked to a Magento order.')
            );
        }
    }
}
