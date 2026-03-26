<?php
namespace Ipol\DPD;

use \Ipol\DPD\API\User\User as API;
use \Ipol\DPD\API\User\UserInterface;
use \Ipol\DPD\Config\ConfigInterface;
use \Ipol\DPD\Currency\ConverterInterface;

/**
 * Класс калькулятор стоимости доставки
 */
class Calculator
{
	protected static array|false $lastResult = false;

	protected UserInterface $api;

	protected Shipment $shipment;

	protected ?ConverterInterface $currencyConverter = null;

	protected ?string $defaultTariffCode = null;

	protected int|float $minCostWhichUsedDefTariff = 0;

	/**
	 * Возвращает список поддерживаемых тарифов
	 *
	 * @return array
	 */
	public static function TariffList(): array
	{
		return array(
			"PCL" => "DPD Оптимум",
			"CUR" => "DPD Классик",
			"CSM" => "DPD Онлайн-экспресс",
			"ECN" => "DPD Эконом",
			"ECU" => "DPD Эконом ЕАЭС",
			"NDY" => "DPD Экспресс",
			"IND" => "DPD Экспресс-13",
			"BZP" => "DPD 18:00",
			"MXO" => "DPD Стандарт",
			"MAX" => "DPD Максимум",
			"PUP" => "DPD Коробка",
		);
	}

	/**
	 * Возвращает список тарифов которые будут использованы в расчете
	 *
	 * @return array
	 */
	public function AllowedTariffList(): array
	{
		$disableTariffs = (array) $this->getConfig()->get('TARIFF_OFF');
		$tariffs = array_diff_key(static::TariffList(), array_flip($disableTariffs));

		if (($shipment = $this->getShipment()) && $shipment->isPaymentOnDelivery()) {
			$locationTo = $shipment->getReceiver();
			$locationFrom = $shipment->getSender();

			if ($locationTo['COUNTRY_CODE'] == 'BY') {
				$tariffs = array_intersect_key($tariffs, ['CSM' => true]);
			} elseif ($locationFrom['COUNTRY_CODE'] == 'BY') {
				$tariffs = array_intersect_key($tariffs, ['PCL' => true, 'ECN' => true]);
			}
		}

		return $tariffs;
	}

	/**
	 * Возвращает последний расчет
	 *
	 * @return array|false
	 */
	public static function getLastResult(): array|false
	{
		return static::$lastResult;
	}

	/**
	 * Конструктор
	 *
	 * @param \Ipol\DPD\Shipment               $shipment  отправление
	 * @param \Ipol\DPD\API\User\UserInterface|null $api   инстанс API который будет использован в расчете,
	 *                                                    по умолчанию будет взят из конфига
	 */
	public function __construct(Shipment $shipment, ?UserInterface $api = null)
	{
		$this->shipment                  = $shipment;
		$this->api                       = $api ?: API::getInstanceByConfig($this->getConfig());
		$this->defaultTariffCode         = $this->getConfig()->get('DEFAULT_TARIFF_CODE');
		$this->minCostWhichUsedDefTariff = $this->getConfig()->get('DEFAULT_TARIFF_THRESHOLD', 0);

		if ($converter = $shipment->getCurrencyConverter()) {
			$this->setCurrencyConverter($converter);
		}
	}

	/**
	 * Возвращает конфиг
	 *
	 * @return \Ipol\DPD\Config\ConfigInterface
	 */
	public function getConfig(): ConfigInterface
	{
		return $this->getShipment()->getConfig();
	}

	/**
	 * Устанавливает конвертер валюты
	 *
	 * @param \Ipol\DPD\Currency\ConverterInterface $converter
	 *
	 * @return static
	 */
	public function setCurrencyConverter(ConverterInterface $converter): static
	{
		$this->currencyConverter = $converter;

		return $this;
	}

	/**
	 * Возвращает конвертер валюты
	 *
	 * @return \Ipol\DPD\Currency\ConverterInterface|null
	 */
	public function getCurrencyConverter(): ?ConverterInterface
	{
		return $this->currencyConverter;
	}

	/**
	 * Устанавливает посылку для расчета стоимости
	 *
	 * @param \Ipol\DPD\Shipment $shipment
	 *
	 * @return static
	 */
	public function setShipment(Shipment $shipment): static
	{
		$this->shipment = $shipment;

		return $this;
	}

	/**
	 * Возвращает посылку для расчета стоимости
	 *
	 * @return \Ipol\DPD\Shipment
	 */
	public function getShipment(): Shipment
	{
		return $this->shipment;
	}

	/**
	 * Устанавливает тариф и порог мин. стоимости доставки
	 * при не достижении которого будет использован переданный тариф
	 *
	 * @param string $tariffCode
	 * @param float  $minCostWhichUsedTariff
	 *
	 * @return static
	 */
	public function setDefaultTariff(string $tariffCode, int|float $minCostWhichUsedTariff = 0): static
	{
		$this->defaultTariffCode = $tariffCode;
		$this->minCostWhichUsedDefTariff = $minCostWhichUsedTariff;

		return $this;
	}

	/**
	 * Возвращает тариф по умолчанию
	 *
	 * @return string|null
	 */
	public function getDefaultTariff(): ?string
	{
		return $this->defaultTariffCode;
	}

	/**
	 * Возвращает порог стоимости доставки при недостижении которого
	 * будет использован тариф по умолчанию
	 *
	 * @return float
	 */
	public function getMinCostWhichUsedDefTariff(): int|float
	{
		return $this->minCostWhichUsedDefTariff;
	}

	/**
	 * Расчитывает стоимость доставки.
	 *
	 * Возвращает оптимальный тариф доставки (минимальный по цене для клиента)
	 *
	 * При передачи параметра $currency и установки конвертера, стоимость будет
	 * автоматически сконвертирована в переданную валюту
	 *
	 * @see setCurrencyConverter
	 *
	 * @param string|false $currency валюта
	 *
	 * @return array|false
	 */
	public function calculate(string|false $currency = false): array|false
	{
		if (!$this->getShipment()->isPossibileDelivery()) {
			return false;
		}

		$calcByParcel = $this->getConfig()->get('CALCULATE_BY_PARCEL') == 'Y';

		$parms = $this->getServiceParmsArray($calcByParcel);
		$tariffs = $this->getListFromService($parms, $calcByParcel);

		if (empty($tariffs)) {
			return false;
		}

		$tariff = $this->getActualTariff($tariffs);
		$tariff = $this->adjustTariffWithCommission($tariff);
		$tariff = $this->adjustTariffWithMarkup($tariff);
		$tariff = $this->convertCurrency($tariff, $currency);

		return self::$lastResult = $tariff;
	}

	/**
	 * @param string|false $currency
	 *
	 * @return array|false
	 */
	public function calculateAll(string|false $currency = false): array|false
	{
		if (!$this->getShipment()->isPossibileDelivery()) {
			return false;
		}

		$calcByParcel = $this->getConfig()->get('CALCULATE_BY_PARCEL') == 'Y';

		$parms = $this->getServiceParmsArray($calcByParcel);
		$tariffs = $this->getListFromService($parms, $calcByParcel);

		if (empty($tariffs)) {
			return false;
		}

		foreach ($tariffs as $k => $tariff) {
			$tariff = $this->adjustTariffWithCommission($tariff);
			$tariff = $this->adjustTariffWithMarkup($tariff);
			$tariff = $this->convertCurrency($tariff, $currency);

			$tariffs[$k] = $tariff;
		}

		return $tariffs;
	}

	/**
	 * Расчитывает стоимость доставки с помощью конкретного тарифа
	 *
	 * Возвращает стоимость доставки c помощью указанного тарифа
	 *
	 * @param  string       $tariffCode код тарифа
	 * @param  string|false $currency   валюта
	 *
	 * @return array|false
	 */
	public function calculateWithTariff(string $tariffCode, string|false $currency = false): array|false
	{
		if (!$this->getShipment()->isPossibileDelivery()) {
			return false;
		}

		$parms = $this->getServiceParmsArray();
		$tariffs = $this->getListFromService($parms);

		if (empty($tariffs)) {
			return false;
		}

		foreach($tariffs as $tariff) {
			if ($tariff['SERVICE_CODE'] == $tariffCode) {
				$tariff = $this->adjustTariffWithCommission($tariff);
				$tariff = $this->adjustTariffWithMarkup($tariff);
				$tariff = $this->convertCurrency($tariff, $currency);

				return self::$lastResult = $tariff;
			}
		}

		return false;
	}

	/**
	 * Корректирует стоимость тарифа с учетом комиссии на наложенный платеж
	 *
	 * @param  array $tariff
	 *
	 * @return array
	 */
	public function adjustTariffWithCommission(array $tariff): array
	{
		$defaultPrice  = $this->getConfig()->get('DEFAULT_PRICE');

		if (is_numeric($defaultPrice)) {
			$tariff['COST'] = $defaultPrice;
		} else {
			$defaultPrice = explode('|', (string) $defaultPrice);

			if (!empty($defaultPrice[0]) && is_numeric($defaultPrice[0]) && !$this->getShipment()->getSelfDelivery()) {
				$tariff['COST'] = $defaultPrice[0];
			} elseif (!empty($defaultPrice[1]) && is_numeric($defaultPrice[1]) && $this->getShipment()->getSelfDelivery()) {
				$tariff['COST'] = $defaultPrice[1];
			}
		}

		if (!$this->getShipment()->isPaymentOnDelivery()) {
			return $tariff;
		}

		$payment = $this->getShipment()->getPaymentMethod();

		$useCommission     = $this->getConfig()->get('COMMISSION_NPP_CHECK',   false, $payment['PERSONE_TYPE_ID']);
		$commissionPercent = $this->getConfig()->get('COMMISSION_NPP_PERCENT', 2,     $payment['PERSONE_TYPE_ID']);
		$minCommission     = $this->getConfig()->get('COMMISSION_NPP_MINSUM',  0,     $payment['PERSONE_TYPE_ID']);

		if (!$useCommission) {
			return $tariff;
		}

		$sum = ($this->getShipment()->getPrice() * $commissionPercent / 100);
		$tariff['COST'] += $sum < $minCommission ? $minCommission : $sum;

		return $tariff;
	}

	/**
	 * Добавляет наценку на тариф
	 *
	 * @param array $tariff
	 *
	 * @return array
	 */
	public function adjustTariffWithMarkup(array $tariff): array
	{
		$markup = $this->getConfig()->get('MARKUP', ['VALUE' => 0, 'TYPE' => 'FIXED']);

		if (empty($markup)
			|| empty($markup['VALUE'])
			|| empty($markup['TYPE'])
			|| !in_array($markup['TYPE'], ['FIXED', 'PERCENT'])
		) {
			return $tariff;
		}

		if ($markup['TYPE'] == 'FIXED') {
			$sum = $markup['VALUE'];
		} else {
			$sum = $tariff['COST'] * $markup['VALUE'] / 100;
		}

		$tariff['COST'] = $tariff['COST'] + $sum;

		return $tariff;
	}

	/**
	 * Возвращает параметры для передачи в API
	 *
	 * @param bool $calcByParcel
	 *
	 * @return array
	 */
	public function getServiceParmsArray(bool $calcByParcel = false): array
	{
		$ret = [
			'PICKUP'         => $this->getShipment()->getSender(),
			'DELIVERY'       => $this->getShipment()->getReceiver(),
			'SELF_PICKUP'    => $this->getShipment()->getSelfPickup()   ? 1 : 0,
			'SELF_DELIVERY'  => $this->getShipment()->getSelfDelivery() ? 1 : 0,
			'DECLARED_VALUE' => $this->getShipment()->getDeclaredValue() ? round($this->shipment->getPrice(), 2) : 0,
			'SERVICE_CODE'   => implode(',', array_keys($this->AllowedTariffList())),
		];

		if ($calcByParcel) {
			$ret['PARCEL'] = [];

			foreach ($this->getShipment()->getItems() as $item) {
				$ret['PARCEL'][] = [
					'WEIGHT'   => $item['WEIGHT'] / 1000,
					'WIDTH'    => $item['DIMENSIONS']['WIDTH']  / 10,
					'HEIGHT'   => $item['DIMENSIONS']['HEIGHT'] / 10,
					'LENGTH'   => $item['DIMENSIONS']['LENGTH'] / 10,
					'QUANTITY' => $item['QUANTITY'],
				];
			}
		} else {
			$ret['WEIGHT'] = $this->getShipment()->getWeight();
			$ret['VOLUME'] = $this->getShipment()->getVolume();
		}

		return $ret;
	}

	/**
	 * Выполняет расчет через API
	 *
	 * Возвращает список тарифов и их стоимость с учетом используемых тарифов
	 *
	 * @param  array $parms         массив параметров для расчета
	 * @param  bool  $calcByParcel
	 *
	 * @return array
	 */
	public function getListFromService(array $parms, bool $calcByParcel = false): array
	{
		if (isset($parms['VOLUME']) && $parms['VOLUME'] <= 0) {
			unset($parms['VOLUME']);
		}

		if ($calcByParcel) {
			$tariffs = $this->api->getService('calculator')->getServiceCostByParcels($parms);
		} else {
			$tariffs = $this->api->getService('calculator')->getServiceCost($parms);
		}

		if (!$tariffs) {
			return [];
		}

		return array_intersect_key($tariffs, $this->AllowedTariffList());
	}

	/**
	 * Ищет оптимальный тариф среди списка
	 *
	 * @param  array $tariffs
	 *
	 * @return array
	 */
	protected function getActualTariff(array $tariffs): array
	{
		$defaultTariff = false;
		$actualTariff  = reset($tariffs);

		foreach($tariffs as $tariff) {
			if ($tariff['SERVICE_CODE'] == $this->getDefaultTariff()) {
				$defaultTariff = $tariff;
			}

			if ($tariff['COST'] < $actualTariff['COST']) {
				$actualTariff = $tariff;
			}
		}

		if ($defaultTariff
			&& $actualTariff['COST'] < $this->getMinCostWhichUsedDefTariff()
		) {
			return $defaultTariff;
		}

		return $actualTariff;
	}

	/**
	 * Конвертирует стоимость доставки в указанную валюту
	 *
	 * @param array        $tariff
	 * @param string|false $currencyTo
	 *
	 * @return array
	 */
	protected function convertCurrency(array $tariff, string|false $currencyTo): array
	{
		$converter = $this->getCurrencyConverter();

		if ($converter) {
			$currencyFrom = $this->api->getClientCurrency();
			$currencyTo   = $currencyTo ?: $currencyFrom;

			$tariff['COST']     = $converter->convert($tariff['COST'], $currencyFrom, $currencyTo);
			$tariff['CURRENCY'] = $currencyTo;
		}

		return $tariff;
	}
}
