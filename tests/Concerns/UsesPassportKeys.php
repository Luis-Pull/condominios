<?php

namespace Tests\Concerns;

use RuntimeException;

/**
 * For a test that issues or reads real tokens: the keys that sign them exist only in memory, never in a file.
 *
 * A test that only needs a user logged in does not need it: Passport::actingAs() uses no key.
 */
trait UsesPassportKeys
{
    /** @var array{private: string, public: string}|null */
    private static ?array $passportKeys = null;

    protected function setUpUsesPassportKeys(): void
    {
        self::$passportKeys ??= $this->makePassportKeys();

        config([
            'passport.private_key' => self::$passportKeys['private'],
            'passport.public_key'  => self::$passportKeys['public'],
        ]);
    }

    /**
     * @return array{private: string, public: string}
     */
    private function makePassportKeys(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($key === false || ! openssl_pkey_export($key, $private) || ! $details = openssl_pkey_get_details($key)) {
            throw new RuntimeException('OpenSSL did not create the keys of the test: ' . openssl_error_string());
        }

        return ['private' => $private, 'public' => $details['key']];
    }
}
