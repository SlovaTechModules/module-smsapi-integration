<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Block\Adminhtml\System\Config;

use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Html\Select;
use Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory;

/**
 * The list of all order statuses, the store's own ones included.
 */
class StatusSelect extends Select
{
    /**
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly CollectionFactory $collectionFactory,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Called by the table with the name of the form field.
     *
     * @param string $name
     * @return $this
     */
    public function setInputName(string $name): self
    {
        return $this->setData('name', $name);
    }

    /**
     * Called by the table with the id of the form field.
     *
     * @param string $id
     * @return $this
     */
    public function setInputId(string $id): self
    {
        return $this->setId($id);
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        if (!$this->getOptions()) {
            $this->setOptions($this->collectionFactory->create()->orderByLabel()->toOptionArray());
        }
        $this->setClass('admin__control-select');
        $this->setTitle((string) __('Order Status'));

        return parent::_toHtml();
    }
}
