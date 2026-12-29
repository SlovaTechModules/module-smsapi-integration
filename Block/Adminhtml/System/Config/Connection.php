<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * The two checks under the settings: the balance and sender names of the account, and a test SMS.
 */
class Connection extends Field
{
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
    protected function _getElementHtml(AbstractElement $element): string
    {
        $id = $element->getHtmlId();
        $params = array_filter(['website' => $this->getRequest()->getParam('website')]);
        $script = $this->getScript(
            $id,
            $this->getUrl('slova_smsapi/connection/check', $params),
            $this->getUrl('slova_smsapi/connection/testSms', $params)
        );
        $escaper = $this->_escaper;

        return sprintf(
            '<button type="button" class="action-default" id="%1$s_check">%2$s</button>'
            . '<div class="admin__field-control" id="%1$s_test">'
            . '<input type="tel" class="input-text admin__control-text" id="%1$s_phone" placeholder="%3$s"'
            . ' aria-label="%3$s"/> <button type="button" class="action-default" id="%1$s_send">%4$s</button></div>'
            . '<p id="%1$s_result" role="status"></p><p class="note"><span>%5$s</span></p>',
            $escaper->escapeHtmlAttr($id),
            $escaper->escapeHtml(__('Check Connection')),
            $escaper->escapeHtmlAttr(__('Phone Number')),
            $escaper->escapeHtml(__('Send a Test SMS')),
            $escaper->escapeHtml(__('Save the settings first: both checks use the saved ones. A test SMS uses credit, unless Test Mode is on.'))
        )
        . $this->secureHtmlRenderer->renderStyleAsTag('margin-top:8px;display:flex;gap:8px', '#' . $id . '_test')
        . $this->secureHtmlRenderer->renderStyleAsTag('white-space:nowrap', '#' . $id . '_send')
        . $this->secureHtmlRenderer->renderStyleAsTag('margin-top:8px;white-space:pre-line', '#' . $id . '_result')
        . $this->secureHtmlRenderer->renderTag('script', [], $script, false);
    }

    /**
     * No scope switch or inherit checkbox for buttons.
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element)
    {
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();

        return parent::render($element);
    }

    /**
     * What the two buttons do.
     *
     * @param string $id
     * @param string $checkUrl
     * @param string $sendUrl
     * @return string
     */
    private function getScript(string $id, string $checkUrl, string $sendUrl): string
    {
        $values = json_encode(
            [
                'id' => $id,
                'check' => $checkUrl,
                'send' => $sendUrl,
                'wait' => (string) __('One moment...'),
            ],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR
        );

        return <<<JS
(function (c) {
    var get = function (part) { return document.getElementById(c.id + part); };
    var show = function (text, color) { get('_result').textContent = text; get('_result').style.color = color; };
    var ask = function (url, fields) {
        var body = new URLSearchParams(fields);
        body.set('form_key', window.FORM_KEY);
        show(c.wait, '');
        get('_check').disabled = get('_send').disabled = true;
        fetch(url + '?isAjax=true', {method: 'POST', credentials: 'same-origin', body: body})
            .then(function (r) { return r.json(); })
            .then(function (d) { show(d.message, d.success ? '#185b00' : '#e22626'); })
            .catch(function (e) { show(String(e), '#e22626'); })
            .finally(function () { get('_check').disabled = get('_send').disabled = false; });
    };
    get('_check').addEventListener('click', function () { ask(c.check, {}); });
    get('_send').addEventListener('click', function () { ask(c.send, {phone: get('_phone').value}); });
    get('_phone').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); get('_send').click(); }
    });
})({$values});
JS;
    }
}
