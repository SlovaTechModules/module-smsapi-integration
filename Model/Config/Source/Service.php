<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The SMSAPI sites, each with its own accounts.
 */
class Service implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'ro', 'label' => __('smsapi.ro (Romania)')],
            ['value' => 'pl', 'label' => __('smsapi.pl (Poland)')],
            ['value' => 'bg', 'label' => __('smsapi.bg (Bulgaria)')],
            ['value' => 'com', 'label' => __('smsapi.com (international)')],
        ];
    }
}
