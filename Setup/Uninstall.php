<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Setup;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UninstallInterface;
use Slova\Smsapi\Model\OrderSms\Outbox;

/**
 * Removes the module's table and settings, the token included. The comments in the orders stay.
 */
class Uninstall implements UninstallInterface
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritdoc
     */
    public function uninstall(SchemaSetupInterface $setup, ModuleContextInterface $context): void
    {
        $setup->startSetup();
        $this->resource->getConnection('sales')->dropTable($this->resource->getTableName(Outbox::TABLE, 'sales'));
        $setup->getConnection()->delete($setup->getTable('core_config_data'), ['path LIKE ?' => 'slova_smsapi/%']);
        $setup->getConnection()->delete($setup->getTable('flag'), ['flag_code = ?' => 'slova_smsapi_low_balance']);
        $setup->endSetup();
    }
}
