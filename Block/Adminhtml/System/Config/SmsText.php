<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\App\Area;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Store\Model\App\Emulation;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Text;

/**
 * An SMS text, with the standard one under it in the language of the store view.
 */
class SmsText extends Field
{
    /**
     * @param Context $context
     * @param SecureHtmlRenderer $secureHtmlRenderer
     * @param Emulation $emulation
     * @param Text $text
     * @param array $data
     */
    public function __construct(
        Context $context,
        SecureHtmlRenderer $secureHtmlRenderer,
        private readonly Emulation $emulation,
        private readonly Text $text,
        array $data = []
    ) {
        parent::__construct($context, $data, $secureHtmlRenderer);
    }

    /**
     * @inheritdoc
     */
    public function render(AbstractElement $element)
    {
        $event = str_contains((string) $element->getHtmlId(), Outbox::SHIPMENT) ? Outbox::SHIPMENT : Outbox::NEW_ORDER;
        $element->setData('rows', 3);
        $element->setData('comment', $this->_escaper->escapeHtml(
            __('Leave empty to send the standard text: "%1"', $this->getStandardText($event))
        ));

        return parent::render($element);
    }

    /**
     * The standard text as the customers of the open store view, or of the default one, get it.
     *
     * @param string $event
     * @return string
     */
    private function getStandardText(string $event): string
    {
        $request = $this->getRequest();
        $store = $request->getParam('store')
            ? $this->_storeManager->getStore($request->getParam('store'))
            : $this->_storeManager->getWebsite($request->getParam('website') ?: true)->getDefaultStore();
        if (!$store) {
            return $this->text->getStandard($event);
        }

        $this->emulation->startEnvironmentEmulation((int) $store->getId(), Area::AREA_FRONTEND, true);
        try {
            return $this->text->getStandard($event);
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }
}
