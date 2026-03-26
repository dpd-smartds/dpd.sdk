<?php

namespace Ipol\DPD\Tests\Unit\API\User;

use Ipol\DPD\API\User\User;
use Ipol\DPD\Config\Config;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    protected function setUp(): void
    {
        // Сбрасываем кеш инстансов между тестами
        $reflection = new \ReflectionProperty(User::class, 'instances');
        $reflection->setValue(null, []);
    }

    public function testGetClientNumber(): void
    {
        $user = new User('12345', 'secret');
        $this->assertSame('12345', $user->getClientNumber());
    }

    public function testGetSecretKey(): void
    {
        $user = new User('12345', 'secret');
        $this->assertSame('secret', $user->getSecretKey());
    }

    public function testIsTestModeFalseByDefault(): void
    {
        $user = new User('12345', 'secret');
        $this->assertFalse($user->isTestMode());
    }

    public function testIsTestModeTrue(): void
    {
        $user = new User('12345', 'secret', true);
        $this->assertTrue($user->isTestMode());
    }

    public function testGetClientCurrency(): void
    {
        $user = new User('12345', 'secret', false, 'RUB');
        $this->assertSame('RUB', $user->getClientCurrency());
    }

    public function testResolveWsdlInTestMode(): void
    {
        $user = new User('12345', 'secret', true);
        $resolved = $user->resolveWsdl('https://ws.dpd.ru/services/calculator2?wsdl');
        $this->assertSame('https://wstest.dpd.ru/services/calculator2?wsdl', $resolved);
    }

    public function testResolveWsdlInProductionMode(): void
    {
        $user = new User('12345', 'secret', false);
        $uri = 'https://ws.dpd.ru/services/calculator2?wsdl';
        $this->assertSame($uri, $user->resolveWsdl($uri));
    }

    public function testGetInstanceByConfigInProductionMode(): void
    {
        $config = new Config([
            'IS_TEST'       => false,
            'KLIENT_NUMBER' => '99999',
            'KLIENT_KEY'    => 'prodkey',
        ]);

        $user = User::getInstanceByConfig($config);
        $this->assertSame('99999', $user->getClientNumber());
        $this->assertSame('prodkey', $user->getSecretKey());
        $this->assertFalse($user->isTestMode());
    }

    public function testGetInstanceByConfigInTestMode(): void
    {
        $config = new Config([
            'IS_TEST'            => true,
            'KLIENT_NUMBER_TEST' => 'testnum',
            'KLIENT_KEY_TEST'    => 'testkey',
        ]);

        $user = User::getInstanceByConfig($config);
        $this->assertSame('testnum', $user->getClientNumber());
        $this->assertSame('testkey', $user->getSecretKey());
        $this->assertTrue($user->isTestMode());
    }

    public function testGetInstanceByConfigReturnsSameInstanceForSameCredentials(): void
    {
        $config = new Config([
            'IS_TEST'       => false,
            'KLIENT_NUMBER' => '11111',
            'KLIENT_KEY'    => 'samekey',
        ]);

        $user1 = User::getInstanceByConfig($config);
        $user2 = User::getInstanceByConfig($config);
        $this->assertSame($user1, $user2);
    }

    public function testIsActiveAccountReturnsFalseWhenNoCredentials(): void
    {
        $config = new Config([
            'IS_TEST'            => true,
            'KLIENT_NUMBER_TEST' => '',
            'KLIENT_KEY_TEST'    => '',
        ]);

        $this->assertFalse(User::isActiveAccount($config));
    }

    public function testIsActiveAccountReturnsTrueWhenCredentialsPresent(): void
    {
        $config = new Config([
            'IS_TEST'            => true,
            'KLIENT_NUMBER_TEST' => 'tnum',
            'KLIENT_KEY_TEST'    => 'tkey',
        ]);

        $this->assertTrue(User::isActiveAccount($config));
    }

    public function testGetInstanceByAliasReturnsFalseWhenNotRegistered(): void
    {
        $this->assertFalse(User::getInstanceByAlias('nonexistent_alias'));
    }

    public function testGetInstanceByAliasReturnsRegisteredInstance(): void
    {
        $user = new User('12345', 'secret', false, 'RUB', 'my_alias');
        $this->assertSame($user, User::getInstanceByAlias('my_alias'));
    }

    public function testGetServiceThrowsForUnknownService(): void
    {
        $user = new User('12345', 'secret');
        $this->expectException(\Exception::class);
        $user->getService('nonexistent_service');
    }
}
