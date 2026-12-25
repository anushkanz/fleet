<?php

namespace App\Modules\Backups\Support;

use RuntimeException;

class BackupCipher
{
    public function key(): string
    {
        $encoded = trim((string) config('backup.encryption_key'));
        if ($encoded === '') {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY is missing.');
        }

        $key = base64_decode($encoded, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY must be 32 bytes, base64-encoded.');
        }

        return $key;
    }

    public function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return $nonce.sodium_crypto_secretbox($plain, $nonce, $this->key());
    }

    public function decrypt(string $boxed): string
    {
        $nonceBytes = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if (strlen($boxed) <= $nonceBytes) {
            throw new RuntimeException('The backup archive is not valid.');
        }

        $plain = sodium_crypto_secretbox_open(
            substr($boxed, $nonceBytes),
            substr($boxed, 0, $nonceBytes),
            $this->key(),
        );
        if ($plain === false) {
            throw new RuntimeException('The backup archive could not be decrypted.');
        }

        return $plain;
    }
}
