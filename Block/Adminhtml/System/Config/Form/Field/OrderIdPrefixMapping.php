<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Block\Adminhtml\System\Config\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

/**
 * Table that maps a channel to its own Order ID prefix in the admin configuration
 */
class OrderIdPrefixMapping extends AbstractFieldArray
{
    public const COLUMN_CHANNEL = 'channel';
    public const COLUMN_PREFIX = 'prefix';

    private ?Renderer\Channels $channelRenderer = null;

    /**
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareToRender()
    {
        $this->addColumn(self::COLUMN_CHANNEL, [
            'label' => (string)__('Channel'),
            'class' => 'required-entry',
            'renderer' => $this->getChannelRenderer(),
        ]);
        $this->addColumn(self::COLUMN_PREFIX, [
            'label' => (string)__('Prefix'),
            'class' => 'required-entry',
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add');
    }

    /**
     * @param DataObject $row
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareArrayRow(DataObject $row)
    {
        $options = [];
        if ($channel = $row->getData(self::COLUMN_CHANNEL)) {
            $hash = $this->getChannelRenderer()->calcOptionHash($channel);
            $options['option_' . $hash] = 'selected="selected"';
        }
        $row->setData('option_extra_attrs', $options);
    }

    /**
     * @return Renderer\Channels
     * @throws LocalizedException
     */
    private function getChannelRenderer(): Renderer\Channels
    {
        if ($this->channelRenderer === null) {
            /** @var Renderer\Channels $renderer */
            $renderer = $this->getLayout()->createBlock(
                Renderer\Channels::class,
                '',
                ['data' => ['is_render_to_js_template' => true]]
            );
            $this->channelRenderer = $renderer;
        }

        return $this->channelRenderer;
    }
}
