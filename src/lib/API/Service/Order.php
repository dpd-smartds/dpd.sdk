<?php
namespace Ipol\DPD\API\Service;

use \Ipol\DPD\API\User\UserInterface;
use \Ipol\DPD\API\Client\ClientInterface;
use \Ipol\DPD\API\Client\Factory as ClientFactory;

/**
 * Служба по работе с заказом
 */
class Order implements ServiceInterface
{
	protected string $wdsl = 'https://ws.dpd.ru/services/order2?wsdl';

	protected ClientInterface $client;

	/**
     * Конструктор класса
     *
     * @param \Ipol\DPD\API\User\UserInterface $user
     */
	public function __construct(UserInterface $user)
	{
		$this->client = ClientFactory::create($this->wdsl, $user);
		$this->client->setCacheTime(0);
	}

	/**
	 * Создает заказ в системе DPD
	 *
	 * @param  array $parms
	 *
	 * @return array
	 */
	public function createOrder(array $parms): array
	{
		return $this->client->invoke('createOrder', $parms, 'orders');
	}

	/**
	 * Отменяет заказ
	 *
	 * @param  int         $internalNumber     Внутренний номер заказа
	 * @param  int         $externalNumber     Номер заказа DPD
	 * @param  string|null $pickupDate         Дата приёма груза
	 *
	 * @return array
	 */
	public function cancelOrder(int $internalNumber, int $externalNumber, ?string $pickupDate = null): array
	{
		return $this->client->invoke('cancelOrder', array(
			'cancel' => array_filter(array(
				'orderNumberInternal' => $internalNumber,
				'orderNum'            => $externalNumber,
				'pickupdate'          => $pickupDate,
			)),
		), 'orders');
	}

	/**
	 * Проверяет статус заказа
	 *
	 * @param int         $internalNumber
	 * @param string|null $pickupDate
	 *
	 * @return array
	 */
	public function getOrderStatus(int $internalNumber, ?string $pickupDate = null): array
	{
		return $this->client->invoke('getOrderStatus', array(
			'order' => array_filter(array(
				'orderNumberInternal' => $internalNumber,
				'datePickup' => $pickupDate,
			)),
		), 'orderStatus');
	}

	/**
	 * Получает файл накладной
	 *
	 * Если не заданы parcelCount или cargoValue, то при формировании файла выводятся параметры из заказа.
	 *
	 * @param  string     $orderNum    Номер заказа DPD
	 * @param  int|null   $parcelCount Количество мест в заказе
	 * @param  float|null $cargoValue  Сумма объявленной ценности, руб.
	 *
	 * @return mixed
	 */
	public function getInvoiceFile(string $orderNum, ?int $parcelCount = null, ?float $cargoValue = null): mixed
	{
		$ret = $this->client->invoke('getInvoiceFile', array_filter(array(
			'orderNum'    => $orderNum,
			'parcelCount' => $parcelCount,
			'cargoValue'  => $cargoValue,
		)), 'request');

		return $ret;
	}

	/**
	 * @param string      $datePickup   Дата приёма груза
	 * @param string|null $regularNum   Номер регулярного заказа DPD
	 * @param string|null $cityPickupId Идентификатор города приёма груза в системе DPD
	 * @param string|null $addressCode  Код адреса в информационных системах заказчика и DPD
	 *
	 * @return mixed
	 */
	public function getRegisterFile(string $datePickup, ?string $regularNum = null, ?string $cityPickupId = null, ?string $addressCode = null): mixed
	{
		return $this->client->invoke('getRegisterFile', array_filter(array(
			'DATE_PICKUP'    => $datePickup,
			'REGULAR_NUM'    => $regularNum,
			'CITY_PICKUP_ID' => $cityPickupId,
			'ADDRESS_CODE'   => $addressCode,
		)), 'request');
	}
}
