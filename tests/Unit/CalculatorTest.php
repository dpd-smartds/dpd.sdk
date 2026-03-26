<?php

namespace Ipol\DPD\Tests\Unit;

use Ipol\DPD\Calculator;
use Ipol\DPD\Config\Config;
use Ipol\DPD\Shipment;
use Ipol\DPD\API\User\UserInterface;
use Ipol\DPD\API\Service\Calculator as CalculatorService;
use PHPUnit\Framework\TestCase;

/**
 * Вспомогательный класс для доступа к protected-методам
 */
class TestableCalculator extends Calculator
{
    public function publicGetActualTariff(array $tariffs): array
    {
        return $this->getActualTariff($tariffs);
    }
}

class CalculatorTest extends TestCase
{
    private function makeConfig(array $overrides = []): Config
    {
        return new Config(array_merge([
            'IS_TEST'       => false,
            'KLIENT_NUMBER' => 'testnum',
            'KLIENT_KEY'    => 'testkey',
        ], $overrides));
    }

    private function makeShipment(?Config $config = null): Shipment
    {
        $config = $config ?? $this->makeConfig();
        $shipment = new Shipment($config);
        $shipment->setSender(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 1]);
        $shipment->setReceiver(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 2]);
        $shipment->setDimensions(100, 100, 200, 1.0);

        return $shipment;
    }

    /** @return UserInterface&\PHPUnit\Framework\MockObject\MockObject */
    private function makeMockApi(): UserInterface
    {
        return $this->createMock(UserInterface::class);
    }

    // -------------------------------------------------------------------------
    // TariffList
    // -------------------------------------------------------------------------

    public function testTariffListContainsAllExpectedTariffs(): void
    {
        $tariffs = Calculator::TariffList();

        $expected = ['PCL', 'CUR', 'CSM', 'ECN', 'ECU', 'NDY', 'IND', 'BZP', 'MXO', 'MAX', 'PUP'];
        foreach ($expected as $code) {
            $this->assertArrayHasKey($code, $tariffs, "Тариф {$code} отсутствует в TariffList");
        }
    }

    public function testTariffListHasCorrectCount(): void
    {
        $this->assertCount(11, Calculator::TariffList());
    }

    // -------------------------------------------------------------------------
    // AllowedTariffList
    // -------------------------------------------------------------------------

    public function testAllowedTariffListReturnsAllWhenNothingDisabled(): void
    {
        $shipment = $this->makeShipment();
        $calc = new Calculator($shipment, $this->makeMockApi());

        $allowed = $calc->AllowedTariffList();
        $this->assertSame(Calculator::TariffList(), $allowed);
    }

    public function testAllowedTariffListExcludesDisabledTariffs(): void
    {
        $config = $this->makeConfig(['TARIFF_OFF' => ['PCL', 'NDY']]);
        $shipment = $this->makeShipment($config);
        $calc = new Calculator($shipment, $this->makeMockApi());

        $allowed = $calc->AllowedTariffList();
        $this->assertArrayNotHasKey('PCL', $allowed);
        $this->assertArrayNotHasKey('NDY', $allowed);
        $this->assertArrayHasKey('CUR', $allowed);
    }

    public function testAllowedTariffListForByReceiver(): void
    {
        $config = $this->makeConfig([
            'KLIENT_NUMBER_BY'   => 'bynum',
            'KLIENT_KEY_BY'      => 'bykey',
            'COMMISSION_NPP_PAYMENT' => [1 => [5]],
        ]);
        $shipment = new Shipment($config);
        $shipment->setSender(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 1]);
        $shipment->setReceiver(['COUNTRY_CODE' => 'BY', 'CITY_ID' => 2]);
        $shipment->setPaymentMethod(1, 5);

        $calc = new Calculator($shipment, $this->makeMockApi());

        $allowed = $calc->AllowedTariffList();
        $this->assertArrayHasKey('CSM', $allowed);
        $this->assertCount(1, $allowed);
    }

    public function testAllowedTariffListForBySender(): void
    {
        $config = $this->makeConfig([
            'KLIENT_NUMBER_BY'   => 'bynum',
            'KLIENT_KEY_BY'      => 'bykey',
            'COMMISSION_NPP_PAYMENT' => [1 => [5]],
        ]);
        $shipment = new Shipment($config);
        $shipment->setSender(['COUNTRY_CODE' => 'BY', 'CITY_ID' => 1]);
        $shipment->setReceiver(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 2]);
        $shipment->setPaymentMethod(1, 5);

        $calc = new Calculator($shipment, $this->makeMockApi());

        $allowed = $calc->AllowedTariffList();
        $this->assertArrayHasKey('PCL', $allowed);
        $this->assertArrayHasKey('ECN', $allowed);
        $this->assertCount(2, $allowed);
    }

    // -------------------------------------------------------------------------
    // adjustTariffWithMarkup
    // -------------------------------------------------------------------------

    public function testMarkupNotAppliedWhenZero(): void
    {
        $config = $this->makeConfig(['MARKUP' => ['VALUE' => 0, 'TYPE' => 'FIXED']]);
        $calc = new Calculator($this->makeShipment($config), $this->makeMockApi());

        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 100.0];
        $result = $calc->adjustTariffWithMarkup($tariff);
        $this->assertSame(100.0, $result['COST']);
    }

    public function testFixedMarkupAddsAbsoluteAmount(): void
    {
        $config = $this->makeConfig(['MARKUP' => ['VALUE' => 50, 'TYPE' => 'FIXED']]);
        $calc = new Calculator($this->makeShipment($config), $this->makeMockApi());

        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 100.0];
        $result = $calc->adjustTariffWithMarkup($tariff);
        $this->assertSame(150.0, $result['COST']);
    }

    public function testPercentMarkupAddsPercentage(): void
    {
        $config = $this->makeConfig(['MARKUP' => ['VALUE' => 10, 'TYPE' => 'PERCENT']]);
        $calc = new Calculator($this->makeShipment($config), $this->makeMockApi());

        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 200.0];
        $result = $calc->adjustTariffWithMarkup($tariff);
        $this->assertSame(220.0, $result['COST']);
    }

    public function testMarkupNotAppliedWithInvalidType(): void
    {
        $config = $this->makeConfig(['MARKUP' => ['VALUE' => 50, 'TYPE' => 'INVALID']]);
        $calc = new Calculator($this->makeShipment($config), $this->makeMockApi());

        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 100.0];
        $result = $calc->adjustTariffWithMarkup($tariff);
        $this->assertSame(100.0, $result['COST']);
    }

    // -------------------------------------------------------------------------
    // adjustTariffWithCommission
    // -------------------------------------------------------------------------

    public function testCommissionNotAppliedWhenPaymentNotOnDelivery(): void
    {
        // Нет COMMISSION_NPP_PAYMENT => isPaymentOnDelivery() = false
        $config = $this->makeConfig();
        $shipment = $this->makeShipment($config);

        $calc = new Calculator($shipment, $this->makeMockApi());
        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 100.0];
        $result = $calc->adjustTariffWithCommission($tariff);
        $this->assertSame(100.0, $result['COST']);
    }

    public function testCommissionAppliedWhenPaymentOnDelivery(): void
    {
        $config = $this->makeConfig([
            'COMMISSION_NPP_CHECK'   => [1 => true],
            'COMMISSION_NPP_PERCENT' => [1 => 3],
            'COMMISSION_NPP_MINSUM'  => [1 => 0],
            'COMMISSION_NPP_PAYMENT' => [1 => [5]],
        ]);
        $shipment = new Shipment($config);
        $shipment->setSender(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 1]);
        $shipment->setReceiver(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 2]);
        $shipment->setPaymentMethod(1, 5);
        $shipment->setPrice(1000.0);

        $calc = new Calculator($shipment, $this->makeMockApi());
        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 200.0];
        $result = $calc->adjustTariffWithCommission($tariff);

        // 3% от 1000 = 30
        $this->assertSame(230.0, $result['COST']);
    }

    public function testMinimumCommissionApplied(): void
    {
        $config = $this->makeConfig([
            'COMMISSION_NPP_CHECK'   => [1 => true],
            'COMMISSION_NPP_PERCENT' => [1 => 1],   // 1% от 100 = 1, но минимум 50
            'COMMISSION_NPP_MINSUM'  => [1 => 50],
            'COMMISSION_NPP_PAYMENT' => [1 => [5]],
        ]);
        $shipment = new Shipment($config);
        $shipment->setSender(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 1]);
        $shipment->setReceiver(['COUNTRY_CODE' => 'RU', 'CITY_ID' => 2]);
        $shipment->setPaymentMethod(1, 5);
        $shipment->setPrice(100.0);

        $calc = new Calculator($shipment, $this->makeMockApi());
        $tariff = ['SERVICE_CODE' => 'PCL', 'COST' => 200.0];
        $result = $calc->adjustTariffWithCommission($tariff);

        // min(1, 50) = 50
        $this->assertSame(250.0, $result['COST']);
    }

    // -------------------------------------------------------------------------
    // getActualTariff (via TestableCalculator)
    // -------------------------------------------------------------------------

    public function testActualTariffReturnsCheapestTariff(): void
    {
        // Отключаем порог (0), чтобы тариф по умолчанию не перекрывал дешёвый
        $config = $this->makeConfig(['DEFAULT_TARIFF_THRESHOLD' => 0]);
        $calc = new TestableCalculator($this->makeShipment($config), $this->makeMockApi());

        $tariffs = [
            'PCL' => ['SERVICE_CODE' => 'PCL', 'COST' => 300.0],
            'CUR' => ['SERVICE_CODE' => 'CUR', 'COST' => 150.0],
            'NDY' => ['SERVICE_CODE' => 'NDY', 'COST' => 500.0],
        ];

        $result = $calc->publicGetActualTariff($tariffs);
        $this->assertSame('CUR', $result['SERVICE_CODE']);
    }

    public function testActualTariffUsesDefaultWhenBelowThreshold(): void
    {
        $config = $this->makeConfig([
            'DEFAULT_TARIFF_CODE'      => 'PCL',
            'DEFAULT_TARIFF_THRESHOLD' => 500,
        ]);
        $calc = new TestableCalculator($this->makeShipment($config), $this->makeMockApi());

        // CUR самый дешёвый (200), но ниже порога 500 → должен вернуться PCL
        $tariffs = [
            'PCL' => ['SERVICE_CODE' => 'PCL', 'COST' => 300.0],
            'CUR' => ['SERVICE_CODE' => 'CUR', 'COST' => 200.0],
        ];

        $result = $calc->publicGetActualTariff($tariffs);
        $this->assertSame('PCL', $result['SERVICE_CODE']);
    }

    public function testActualTariffIgnoresThresholdWhenAboveIt(): void
    {
        $config = $this->makeConfig([
            'DEFAULT_TARIFF_CODE'      => 'PCL',
            'DEFAULT_TARIFF_THRESHOLD' => 100,
        ]);
        $calc = new TestableCalculator($this->makeShipment($config), $this->makeMockApi());

        // CUR самый дешёвый (200 > 100), порог не срабатывает → вернётся CUR
        $tariffs = [
            'PCL' => ['SERVICE_CODE' => 'PCL', 'COST' => 300.0],
            'CUR' => ['SERVICE_CODE' => 'CUR', 'COST' => 200.0],
        ];

        $result = $calc->publicGetActualTariff($tariffs);
        $this->assertSame('CUR', $result['SERVICE_CODE']);
    }

    // -------------------------------------------------------------------------
    // setDefaultTariff / getDefaultTariff
    // -------------------------------------------------------------------------

    public function testSetDefaultTariff(): void
    {
        $calc = new Calculator($this->makeShipment(), $this->makeMockApi());
        $calc->setDefaultTariff('NDY', 1000);

        $this->assertSame('NDY', $calc->getDefaultTariff());
        $this->assertSame(1000, $calc->getMinCostWhichUsedDefTariff());
    }

    // -------------------------------------------------------------------------
    // calculate / calculateAll через мок API
    // -------------------------------------------------------------------------

    public function testCalculateReturnsFalseWhenDeliveryNotPossible(): void
    {
        $config = $this->makeConfig();
        $shipment = new Shipment($config); // нет sender и receiver

        $calc = new Calculator($shipment, $this->makeMockApi());
        $this->assertFalse($calc->calculate());
    }

    public function testCalculateAllReturnsFalseWhenDeliveryNotPossible(): void
    {
        $config = $this->makeConfig();
        $shipment = new Shipment($config);

        $calc = new Calculator($shipment, $this->makeMockApi());
        $this->assertFalse($calc->calculateAll());
    }

    public function testCalculateReturnsOptimalTariff(): void
    {
        $serviceReturns = [
            'PCL' => ['SERVICE_CODE' => 'PCL', 'COST' => 300.0],
            'CUR' => ['SERVICE_CODE' => 'CUR', 'COST' => 150.0],
        ];

        $mockService = $this->createMock(CalculatorService::class);
        $mockService->method('getServiceCost')->willReturn($serviceReturns);

        $mockApi = $this->makeMockApi();
        $mockApi->method('getService')->with('calculator')->willReturn($mockService);

        $config = $this->makeConfig(['DEFAULT_TARIFF_THRESHOLD' => 0]);
        $shipment = $this->makeShipment($config);
        $calc = new Calculator($shipment, $mockApi);

        $result = $calc->calculate();
        $this->assertIsArray($result);
        $this->assertSame('CUR', $result['SERVICE_CODE']);
        $this->assertSame(150.0, $result['COST']);
    }

    public function testCalculateAllReturnsAllTariffs(): void
    {
        $serviceReturns = [
            'PCL' => ['SERVICE_CODE' => 'PCL', 'COST' => 300.0],
            'CUR' => ['SERVICE_CODE' => 'CUR', 'COST' => 150.0],
        ];

        $mockService = $this->createMock(CalculatorService::class);
        $mockService->method('getServiceCost')->willReturn($serviceReturns);

        $mockApi = $this->makeMockApi();
        $mockApi->method('getService')->with('calculator')->willReturn($mockService);

        $calc = new Calculator($this->makeShipment(), $mockApi);
        $result = $calc->calculateAll();

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertArrayHasKey('PCL', $result);
        $this->assertArrayHasKey('CUR', $result);
    }

    public function testCalculateReturnsFalseWhenServiceReturnsEmpty(): void
    {
        $mockService = $this->createMock(CalculatorService::class);
        $mockService->method('getServiceCost')->willReturn([]);

        $mockApi = $this->makeMockApi();
        $mockApi->method('getService')->willReturn($mockService);

        $calc = new Calculator($this->makeShipment(), $mockApi);
        $this->assertFalse($calc->calculate());
    }

    public function testGetLastResultStoredAfterCalculate(): void
    {
        $serviceReturns = [
            'PCL' => ['SERVICE_CODE' => 'PCL', 'COST' => 300.0],
        ];

        $mockService = $this->createMock(CalculatorService::class);
        $mockService->method('getServiceCost')->willReturn($serviceReturns);

        $mockApi = $this->makeMockApi();
        $mockApi->method('getService')->willReturn($mockService);

        $config = $this->makeConfig(['DEFAULT_TARIFF_THRESHOLD' => 0]);
        $calc = new Calculator($this->makeShipment($config), $mockApi);
        $calc->calculate();

        $last = Calculator::getLastResult();
        $this->assertIsArray($last);
        $this->assertSame('PCL', $last['SERVICE_CODE']);
    }
}
