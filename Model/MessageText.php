<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model;

/**
 * Keeps a text inside the SMS alphabet (GSM 03.38) where plain letters can stand in.
 *
 * One letter outside it cuts an SMS from 160 to 70 characters. SMSAPI's own "normalize" option leaves out
 * letters such as ă, ș and ț, so it is done here.
 */
class MessageText
{
    /**
     * Everything the SMS alphabet has, its extension included.
     */
    private const GSM = '@£$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZ'
        . 'ÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€' . "\n\r";

    /**
     * What Latin-ASCII leaves as it is.
     */
    private const PLAIN = ['„' => '"', '`' => "'", "\t" => ' '];

    /**
     * Replace the letters outside the SMS alphabet.
     *
     * A text that needs the 70 characters anyway (Cyrillic, Greek, Arabic, an emoji) stays exactly as written:
     * plain letters would save nothing.
     *
     * @param string $text
     * @return string
     */
    public function simplify(string $text): string
    {
        // One character for a letter and its accent; prices bring no-break spaces and direction marks.
        $composed = \Normalizer::normalize($text, \Normalizer::FORM_C);
        $composed = preg_replace(['/\p{Zs}/u', '/\p{Cf}/u'], [' ', ''], $composed === false ? $text : $composed);
        if ($composed === null) {
            return $text;
        }

        $result = '';
        foreach (mb_str_split(strtr($composed, self::PLAIN)) as $character) {
            if (!str_contains(self::GSM, $character)) {
                $character = (string) transliterator_transliterate('Latin-ASCII', $character);
                if (preg_match('/^[\x20-\x5F\x61-\x7E]+$/', $character) !== 1) {
                    return $text;
                }
            }
            $result .= $character;
        }

        return $result;
    }
}
