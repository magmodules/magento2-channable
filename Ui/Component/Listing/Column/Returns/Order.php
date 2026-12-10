<?php
/**
 *  Copyright © Magmodules.eu. All rights reserved.
 *  See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Ui\Component\Listing\Column\Returns;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Order Column class for Returns Grid
 */
class Order extends Column
{

    const ORDER_URL = '<a href="%s">#%s</a>';

    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * Order constructor.
     *
     * @param Escaper $escaper
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param array $components
     * @param array $data
     */
    public function __construct(
        Escaper $escaper,
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        array $components = [],
        array $data = []
    ) {
        $this->escaper = $escaper;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     *
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as & $item) {
                $incrementId = !empty($item['magento_increment_id']) && is_scalar($item['magento_increment_id'])
                    ? (string)$this->escaper->escapeHtml((string)$item['magento_increment_id'])
                    : null;
                $item['magento_increment_id'] = $incrementId;
                $orderId = !empty($item['magento_order_id']) ? $item['magento_order_id'] : null;
                if ($orderId > 0) {
                    $orderUrl = $this->context->getUrl(
                        'sales/order/view/',
                        ['order_id' => $orderId]
                    );
                    $item['magento_increment_id'] = sprintf(
                        self::ORDER_URL,
                        $this->escaper->escapeHtml($orderUrl),
                        $incrementId
                    );
                }
            }
        }
        return $dataSource;
    }
}
