<?php

namespace Tests\Unit;

use App\Keys\KeyVault;
use Illuminate\Contracts\Encryption\DecryptException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class KeyVaultTest extends TestCase
{
    public function test_a_code_can_be_read_back_but_is_not_visible(): void
    {
        $vault = $this->vault('a');
        $encrypted = $vault->encrypt('FAKE-1234');

        $this->assertStringNotContainsString('FAKE-1234', $encrypted);
        $this->assertStringNotContainsString('FAKE-1234', (string) base64_decode($encrypted));
        $this->assertSame('FAKE-1234', $vault->decrypt($encrypted));
    }

    public function test_the_same_code_encrypts_differently_but_hashes_the_same(): void
    {
        $vault = $this->vault('a');

        $this->assertNotSame($vault->encrypt('FAKE-1234'), $vault->encrypt('FAKE-1234'));
        $this->assertSame($vault->hash('FAKE-1234'), $vault->hash(' fake-1234 '));
        $this->assertNotSame($vault->hash('FAKE-1234'), $vault->hash('FAKE-1235'));
    }

    public function test_the_hash_needs_the_secret(): void
    {
        $this->assertNotSame($this->vault('a')->hash('FAKE-1234'), $this->vault('b')->hash('FAKE-1234'));
        $this->assertNotSame(hash('sha256', 'FAKE-1234'), $this->vault('a')->hash('FAKE-1234'));
    }

    public function test_another_secret_cannot_read_a_code(): void
    {
        $this->expectException(DecryptException::class);

        $this->vault('b')->decrypt($this->vault('a')->encrypt('FAKE-1234'));
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['base64:'])]
    #[TestWith(['base64:c2hvcnQ='])]
    #[TestWith(['not base64 at all'])]
    public function test_a_missing_or_weak_secret_is_refused(?string $secret): void
    {
        $this->expectException(RuntimeException::class);

        new KeyVault($secret);
    }

    private function vault(string $letter): KeyVault
    {
        return new KeyVault('base64:'.base64_encode(str_repeat($letter, 32)));
    }
}
