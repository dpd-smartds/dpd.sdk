<?php

namespace Ipol\DPD\Tests\Unit\Config;

use Ipol\DPD\Config\Config;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testDefaultWeightDimensions(): void
    {
        $config = new Config();
        $this->assertSame(1000, $config->get('WEIGHT'));
        $this->assertSame(200, $config->get('LENGTH'));
        $this->assertSame(100, $config->get('WIDTH'));
        $this->assertSame(200, $config->get('HEIGHT'));
    }

    public function testDefaultTariffSettings(): void
    {
        $config = new Config();
        $this->assertSame('PCL', $config->get('DEFAULT_TARIFF_CODE'));
        $this->assertSame(500, $config->get('DEFAULT_TARIFF_THRESHOLD'));
        $this->assertSame([], $config->get('TARIFF_OFF'));
    }

    public function testDefaultMarkup(): void
    {
        $config = new Config();
        $markup = $config->get('MARKUP');
        $this->assertSame(0, $markup['VALUE']);
        $this->assertSame('FIXED', $markup['TYPE']);
    }

    public function testDefaultIsTestMode(): void
    {
        $config = new Config();
        $this->assertTrue($config->get('IS_TEST'));
    }

    public function testDefaultDeclaredValue(): void
    {
        $config = new Config();
        $this->assertTrue($config->get('DECLARED_VALUE'));
    }

    public function testGetReturnsDefaultValueForMissingOption(): void
    {
        $config = new Config();
        $this->assertSame('fallback', $config->get('NONEXISTENT_OPTION', 'fallback'));
    }

    public function testGetWithSubKeyReturnsNestedValue(): void
    {
        $config = new Config(['MARKUP' => ['VALUE' => 50, 'TYPE' => 'PERCENT']]);
        $this->assertSame(50, $config->get('MARKUP', null, 'VALUE'));
        $this->assertSame('PERCENT', $config->get('MARKUP', null, 'TYPE'));
    }

    public function testGetWithSubKeyReturnsDefaultWhenSubKeyMissing(): void
    {
        $config = new Config();
        $this->assertSame('default', $config->get('MARKUP', 'default', 'NONEXISTENT'));
    }

    public function testSetOverridesOption(): void
    {
        $config = new Config();
        $config->set('WEIGHT', 2000);
        $this->assertSame(2000, $config->get('WEIGHT'));
    }

    public function testSetReturnsSelf(): void
    {
        $config = new Config();
        $result = $config->set('WEIGHT', 2000);
        $this->assertSame($config, $result);
    }

    public function testConstructorOverridesDefaults(): void
    {
        $config = new Config([
            'WEIGHT'   => 500,
            'IS_TEST'  => false,
            'TARIFF_OFF' => ['PCL', 'CUR'],
        ]);

        $this->assertSame(500, $config->get('WEIGHT'));
        $this->assertFalse($config->get('IS_TEST'));
        $this->assertSame(['PCL', 'CUR'], $config->get('TARIFF_OFF'));
        // Unchanged defaults should remain
        $this->assertSame('PCL', $config->get('DEFAULT_TARIFF_CODE'));
    }

    public function testIsActiveAccountReturnsFalseWhenCredentialsMissing(): void
    {
        $config = new Config([
            'IS_TEST'            => false,
            'KLIENT_NUMBER'      => '',
            'KLIENT_KEY'         => '',
        ]);
        $this->assertFalse($config->isActiveAccount());
    }

    public function testIsActiveAccountReturnsTrueWhenCredentialsSet(): void
    {
        $config = new Config([
            'IS_TEST'       => false,
            'KLIENT_NUMBER' => '12345',
            'KLIENT_KEY'    => 'secret',
        ]);
        $this->assertTrue($config->isActiveAccount());
    }

    public function testIsActiveAccountReturnsFalseWhenOnlyNumberSet(): void
    {
        $config = new Config([
            'IS_TEST'       => false,
            'KLIENT_NUMBER' => '12345',
            'KLIENT_KEY'    => '',
        ]);
        $this->assertFalse($config->isActiveAccount());
    }
}
