<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Service\Token;

use Magento\Framework\App\ResourceConnection;
use Magmodules\Channable\Model\Config\System\BaseRepository;
use Magmodules\Channable\Service\Token\Cipher as TokenCipher;

/**
 * Encrypts a token that is stored in plain text, in every scope it was saved in.
 *
 * Runs on every setup:upgrade rather than once, because a plain-text token can come back: after a
 * rollback to a version that stored it unencrypted, or when it is set with config:set. The token
 * keeps its value, so the connection in Channable stays as it is. A value that is already encrypted
 * is left alone, and a value is only replaced when it decrypts back to the same token.
 */
class EncryptStored
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly TokenCipher $tokenCipher
    ) {
    }

    /**
     * @return int Number of values that were encrypted
     */
    public function execute(): int
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName('core_config_data');

        $values = $connection->fetchPairs(
            $connection->select()
                ->from($table, ['config_id', 'value'])
                ->where('path = ?', BaseRepository::XML_PATH_TOKEN)
        );

        $encryptedCount = 0;
        foreach ($values as $configId => $value) {
            $token = trim((string)$value);
            if ($token === '' || $this->tokenCipher->isEncrypted($token)) {
                continue;
            }

            $encrypted = $this->tokenCipher->encrypt($token);
            if ($this->tokenCipher->decrypt($encrypted) !== $token) {
                continue;
            }

            $connection->update($table, ['value' => $encrypted], ['config_id = ?' => (int)$configId]);
            $encryptedCount++;
        }

        return $encryptedCount;
    }
}
