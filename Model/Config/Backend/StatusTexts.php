<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Model\Order\Config as OrderConfig;
use Slova\Smsapi\Model\OrderSms\TextCheck;

/**
 * The order statuses with an SMS, each with its text.
 */
class StatusTexts extends ArraySerialized
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param TextCheck $textCheck
     * @param OrderConfig $orderConfig
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     * @param Json|null $serializer
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly TextCheck $textCheck,
        private readonly OrderConfig $orderConfig,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        ?Json $serializer = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $resource,
            $resourceCollection,
            $data,
            $serializer
        );
    }

    /**
     * @inheritdoc
     *
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            $rows = [];
            foreach ($value as $id => $row) {
                $status = trim((string) ($row['status'] ?? ''));
                $text = trim((string) ($row['text'] ?? ''));
                if ($status === '' || $text === '') {
                    continue;
                }
                if (in_array($status, array_column($rows, 'status'), true)) {
                    throw new LocalizedException(
                        __('The status "%1" has two SMS texts. Keep one.', $this->orderConfig->getStatusLabel($status))
                    );
                }
                $this->textCheck->validate($text);
                $rows[$id] = ['status' => $status, 'text' => $text];
            }
            $this->setValue($rows);
        }

        return parent::beforeSave();
    }
}
