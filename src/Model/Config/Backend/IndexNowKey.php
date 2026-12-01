<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * The IndexNow key: generated when it is saved empty, otherwise 8 to 128 letters, digits and dashes.
 */
class IndexNowKey extends Value
{
    /**
     * Generates an empty key and checks the format of entered keys.
     *
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave(): self
    {
        $this->setData('value', $this->normalizeKey($this->getData('value')));

        return parent::beforeSave();
    }

    /**
     * Returns the entered key without spaces around it, or a generated key of 32 hexadecimal digits if it is empty.
     *
     * @param mixed $value
     *
     * @return string
     * @throws LocalizedException if the key has other characters or a wrong length
     */
    public function normalizeKey(mixed $value): string
    {
        $key = is_scalar($value) ? trim((string)$value) : '';

        // the key is public, the shop shows it in its key file: it only has to be unique
        if ($key === '') {
            return substr(hash('sha256', uniqid('', true)), 0, 32);
        }

        if (preg_match('/^[a-zA-Z0-9-]{8,128}$/', $key) !== 1) {
            throw new LocalizedException(
                __('The IndexNow key must have 8 to 128 characters: letters, digits and dashes.')
            );
        }

        return $key;
    }
}
