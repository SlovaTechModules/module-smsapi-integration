<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * The table of order statuses and their SMS texts.
 */
class StatusTexts extends AbstractFieldArray
{
    /**
     * The text under its status and not beside it: the table is only as wide as a settings field.
     */
    private const CSS = '%1$s thead { display: none; }
        %1$s tbody tr { display: grid; grid-template-columns: 1fr auto; }
        %1$s tbody td:nth-child(1) { border: 0; }
        %1$s tbody td:nth-child(2) { grid-row: 2; padding: 0 2.5rem 1.3rem 1.5rem; }
        %1$s tbody td.col-actions { grid-column: 2; grid-row: 1 / 3; }
        %1$s select { width: 100%%; }';

    /**
     * @param Context $context
     * @param SecureHtmlRenderer $secureHtmlRenderer
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly SecureHtmlRenderer $secureHtmlRenderer,
        array $data = []
    ) {
        parent::__construct($context, $data, $secureHtmlRenderer);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareToRender()
    {
        $this->addColumn('status', [
            'label' => __('Order Status'),
            'renderer' => $this->getLayout()->createBlock(StatusSelect::class),
        ]);
        $this->addColumn('text', [
            'label' => __('SMS Text'),
            'renderer' => $this->getLayout()->createBlock(TextArea::class),
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string) __('Add Status');
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $css = sprintf(self::CSS, '#' . $element->getHtmlId());

        return $this->secureHtmlRenderer->renderTag('style', [], $css, false) . parent::_getElementHtml($element);
    }
}
