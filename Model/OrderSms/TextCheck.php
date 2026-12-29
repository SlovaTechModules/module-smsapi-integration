<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Framework\Exception\LocalizedException;

/**
 * Finds the mistakes in a text while the merchant can still correct them.
 */
class TextCheck
{
    /**
     * @param Text $text
     */
    public function __construct(private readonly Text $text)
    {
    }

    /**
     * Refuse a text with a placeholder that would reach the customer as it is.
     *
     * @param string $text
     * @return void
     * @throws LocalizedException
     */
    public function validate(string $text): void
    {
        $unknown = $this->text->getUnknownPlaceholders($text);
        if ($unknown) {
            throw new LocalizedException(__(
                'There is no %1 for an SMS text. You can use: %2.',
                implode(', ', $unknown),
                '{' . implode('}, {', Text::PLACEHOLDERS) . '}'
            ));
        }
    }
}
