<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Service\Token;

use Magento\Framework\Encryption\Encryptor;
use Magento\Framework\Encryption\EncryptorInterface;
use Magmodules\Channable\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Channable\Service\Token\Cipher;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Every shop that updates still has its token in plain text until the data patch runs, and some keep
 * it in env.php for good: those have to keep working. An encrypted token that cannot be decrypted
 * must never be replaced by the ciphertext, or the value in the database is a working token again.
 */
class CipherTest extends TestCase
{
    private const TOKEN = 'channable-test-token';
    private const ENCRYPTED = '0:3:c2VjcmV0LWNpcGhlcnRleHQ=';

    private EncryptorInterface&MockObject $encryptor;
    private LogRepository&MockObject $logger;
    private Cipher $cipher;

    protected function setUp(): void
    {
        $this->encryptor = $this->createMock(EncryptorInterface::class);
        $this->logger = $this->createMock(LogRepository::class);
        $this->cipher = new Cipher($this->encryptor, $this->logger);
    }

    public function testPlainTokenIsUsedAsItIs(): void
    {
        $this->encryptor->expects($this->never())->method('decrypt');

        $this->assertSame(self::TOKEN, $this->cipher->decrypt(self::TOKEN));
    }

    public function testEncryptedTokenIsDecrypted(): void
    {
        $this->encryptor->method('decrypt')->with(self::ENCRYPTED)->willReturn(self::TOKEN);

        $this->assertSame(self::TOKEN, $this->cipher->decrypt(self::ENCRYPTED));
    }

    public function testUndecryptableTokenGivesNoTokenAndIsLoggedOnce(): void
    {
        $this->encryptor->method('decrypt')->willReturn('');
        $this->logger->expects($this->once())->method('addErrorLog');

        $this->assertSame('', $this->cipher->decrypt(self::ENCRYPTED));
        $this->assertSame('', $this->cipher->decrypt(self::ENCRYPTED));
    }

    public function testDecryptErrorGivesNoToken(): void
    {
        $this->encryptor->method('decrypt')->willThrowException(new \RuntimeException('bad key'));

        $this->assertSame('', $this->cipher->decrypt(self::ENCRYPTED));
    }

    public function testEmptyValueStaysEmpty(): void
    {
        $this->encryptor->expects($this->never())->method('decrypt');
        $this->encryptor->expects($this->never())->method('encrypt');

        $this->assertSame('', $this->cipher->decrypt(null));
        $this->assertSame('', $this->cipher->decrypt(''));
        $this->assertSame('', $this->cipher->encrypt(''));
    }

    public function testEncryptUsesTheShopKey(): void
    {
        $this->encryptor->method('encrypt')->with(self::TOKEN)->willReturn(self::ENCRYPTED);

        $this->assertSame(self::ENCRYPTED, $this->cipher->encrypt(self::TOKEN));
    }

    public function testNewKeyIsAddedToTheEncryptor(): void
    {
        $encryptor = $this->createMock(Encryptor::class);
        $encryptor->method('exportKeys')->willReturn("oldkey");
        $encryptor->expects($this->once())->method('setNewKey')->with('newkey');

        (new Cipher($encryptor, $this->logger))->addKey('newkey');
    }

    public function testKnownKeyIsNotAddedTwice(): void
    {
        // Keys are numbered by position: a duplicate would make every new value point at a key
        // number env.php does not have.
        $encryptor = $this->createMock(Encryptor::class);
        $encryptor->method('exportKeys')->willReturn("oldkey\nnewkey");
        $encryptor->expects($this->never())->method('setNewKey');

        (new Cipher($encryptor, $this->logger))->addKey('newkey');
    }

    public function testEmptyKeyIsIgnored(): void
    {
        $encryptor = $this->createMock(Encryptor::class);
        $encryptor->expects($this->never())->method('setNewKey');

        (new Cipher($encryptor, $this->logger))->addKey('');
    }

    public function testOnlyMagentoCiphertextCountsAsEncrypted(): void
    {
        $this->assertTrue($this->cipher->isEncrypted('0:3:abc'));
        $this->assertTrue($this->cipher->isEncrypted('12:2:abc'));
        $this->assertFalse($this->cipher->isEncrypted(self::TOKEN));
        $this->assertFalse($this->cipher->isEncrypted(''));
        $this->assertFalse($this->cipher->isEncrypted(null));
    }
}
