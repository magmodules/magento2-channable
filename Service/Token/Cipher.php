<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Service\Token;

use Magento\Framework\Encryption\EncryptorInterface;
use Magmodules\Channable\Api\Log\RepositoryInterface as LogRepository;

/**
 * Stores the Channable token encrypted with the shop's encryption key.
 *
 * A stored value without Magento's "key version:cipher version:" prefix is a token in plain text: saved
 * before the token was encrypted, set with config:set or placed in env.php or config.php. It is used
 * as it is, so the connection keeps working until it is encrypted.
 *
 * A value that is encrypted but cannot be decrypted, after the encryption key changed without the
 * old key, gives no token at all. Falling back to the stored value would turn the ciphertext from the
 * database into a working token.
 */
class Cipher
{
    private const ENCRYPTED_PATTERN = '/^\d+:\d+:/';

    private bool $failureLogged = false;

    public function __construct(
        private readonly EncryptorInterface $encryptor,
        private readonly LogRepository $logger
    ) {
    }

    /**
     * @param string $token
     * @return string
     */
    public function encrypt(string $token): string
    {
        return $token === '' ? '' : $this->encryptor->encrypt($token);
    }

    /**
     * @param string|null $stored Value as stored in the configuration
     * @return string The token, or an empty string when there is none or it cannot be decrypted
     */
    public function decrypt(?string $stored): string
    {
        $stored = trim((string)$stored);
        if ($stored === '' || !$this->isEncrypted($stored)) {
            return $stored;
        }

        try {
            $token = (string)$this->encryptor->decrypt($stored);
        } catch (\Throwable $exception) {
            $token = '';
        }

        if ($token === '' && !$this->failureLogged) {
            $this->failureLogged = true;
            $this->logger->addErrorLog(
                'Token',
                'The Channable token cannot be decrypted with the current encryption key. '
                . 'Generate a new token with bin/magento channable:generate:token --force=1 and update it in Channable.'
            );
        }

        return $token;
    }

    /**
     * Makes a key that was just added to env.php available for encrypting.
     *
     * Magento's key change works with an encryptor instance of its own, so the shared instance used
     * here does not know the new key yet. Keys are numbered by position, so a key is never added twice.
     *
     * @param string $key
     * @return void
     */
    public function addKey(string $key): void
    {
        if ($key === ''
            || !method_exists($this->encryptor, 'setNewKey')
            || !method_exists($this->encryptor, 'exportKeys')
        ) {
            return;
        }

        $keys = preg_split('/\s+/', trim((string)$this->encryptor->exportKeys()));
        if (!in_array($key, $keys, true)) {
            $this->encryptor->setNewKey($key);
        }
    }

    /**
     * @param string|null $stored
     * @return bool
     */
    public function isEncrypted(?string $stored): bool
    {
        return (bool)preg_match(self::ENCRYPTED_PATTERN, (string)$stored);
    }
}
