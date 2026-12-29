<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Block\Adminhtml\System\Config;

use Magento\Framework\View\Element\AbstractBlock;

/**
 * A field of three lines for the table of statuses, where Magento offers only one.
 */
class TextArea extends AbstractBlock
{
    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        // Both come from the table, where <%- _id %> is filled in by the page.
        return sprintf(
            '<textarea id="%1$s" name="%2$s" aria-label="%3$s" placeholder="%3$s" rows="3"'
            . ' class="admin__control-textarea"></textarea>',
            $this->getData('input_id'),
            $this->getData('input_name'),
            $this->_escaper->escapeHtmlAttr((string) __('SMS Text'))
        );
    }
}
