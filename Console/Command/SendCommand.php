<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Console\Command;

use Slova\Smsapi\Api\SmsSenderInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Sends one SMS with the saved settings.
 */
class SendCommand extends Command
{
    /**
     * @param SmsSenderInterface $smsSender
     */
    public function __construct(private readonly SmsSenderInterface $smsSender)
    {
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('slova:smsapi:send')
            ->setDescription('Send one SMS through SMSAPI with the saved settings')
            ->addArgument('phone', InputArgument::REQUIRED, 'Phone number')
            ->addArgument('message', InputArgument::REQUIRED, 'Text')
            ->addOption('store', null, InputOption::VALUE_REQUIRED, 'ID of the store whose settings to use', '0')
            ->addOption('country', null, InputOption::VALUE_REQUIRED, 'Country of a number without its code, e.g. DE');
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->smsSender->send(
            (string) $input->getArgument('phone'),
            (string) $input->getArgument('message'),
            (int) $input->getOption('store'),
            $input->getOption('country')
        );
        if (!$result->isSent()) {
            $output->writeln('<error>' . $result->getErrorMessage() . '</error>');

            return Command::FAILURE;
        }
        $output->writeln(
            sprintf('<info>Accepted by SMSAPI.</info> ID %s, %s points', $result->getMessageId(), $result->getPoints())
        );

        return Command::SUCCESS;
    }
}
