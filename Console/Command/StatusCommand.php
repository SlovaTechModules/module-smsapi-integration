<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Console\Command;

use Slova\Smsapi\Model\Account;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\ErrorMessage;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows the balance and the sender names of the account. Sends nothing.
 */
class StatusCommand extends Command
{
    /**
     * @param Account $account
     * @param ErrorMessage $errorMessage
     */
    public function __construct(
        private readonly Account $account,
        private readonly ErrorMessage $errorMessage
    ) {
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('slova:smsapi:status')
            ->setDescription('Show the balance and the active sender names of the SMSAPI account')
            ->addOption('store', null, InputOption::VALUE_REQUIRED, 'ID of the store whose settings to use', '0');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $storeId = (int) $input->getOption('store');
        try {
            $output->writeln('Balance: ' . round($this->account->getPoints($storeId), 3) . ' points');
            $output->writeln('Sender names: ' . (implode(', ', $this->account->getActiveSenders($storeId)) ?: '-'));
        } catch (ApiException $e) {
            $output->writeln('<error>' . $this->errorMessage->get($e->getErrorCode(), $e->getMessage()) . '</error>');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
