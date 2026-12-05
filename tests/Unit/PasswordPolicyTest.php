<?php

declare(strict_types=1);

namespace SagePilot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SagePilot\Security\PasswordPolicy;

final class PasswordPolicyTest extends TestCase
{
    private PasswordPolicy $politique;

    protected function setUp(): void
    {
        $this->politique = new PasswordPolicy();
    }

    public function testMotDePasseRobusteAccepte(): void
    {
        self::assertSame([], $this->politique->verifier('Vanille-Est-2026', 'mag.tamatave'));
    }

    public function testTropCourt(): void
    {
        self::assertNotEmpty($this->politique->verifier('Ab#1cd', ''));
    }

    public function testPasAssezVarie(): void
    {
        self::assertContains('au moins 3 types de caractères parmi minuscules, majuscules, chiffres et symboles',
            $this->politique->verifier('toutenminuscules', ''));
    }

    public function testContenantLIdentifiant(): void
    {
        self::assertContains('ne pas contenir l\'identifiant', $this->politique->verifier('Admin#Super2026', 'admin'));
    }

    public function testHashArgon2idEtVerification(): void
    {
        $hash = $this->politique->hacher('Vanille-Est-2026');
        self::assertStringStartsWith(defined('PASSWORD_ARGON2ID') ? '$argon2id$' : '$2y$', $hash);
        self::assertTrue(password_verify('Vanille-Est-2026', $hash));
        self::assertFalse(password_verify('vanille-est-2026', $hash));
    }
}
