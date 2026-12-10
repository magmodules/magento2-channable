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
 * Reason Column class for Returns Grid
 */
class Reason extends Column
{

    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * Reason constructor.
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
                $reason = !empty($item['reason']) ? $this->escape($item['reason']) : null;
                $comment = !empty($item['comment']) ? $this->escape($item['comment']) : null;
                $item['reason'] = $comment !== null ? $reason . '<br/>' . $comment : $reason;
            }
        }
        return $dataSource;
    }

    /**
     * Escape a value for output in a grid cell that renders HTML
     *
     * @param mixed $value
     * @return string
     */
    private function escape($value): string
    {
        return is_scalar($value) ? (string)$this->escaper->escapeHtml((string)$value) : '';
    }
}
