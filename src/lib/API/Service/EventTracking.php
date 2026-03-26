<?php
namespace Ipol\DPD\API\Service;

use \Ipol\DPD\API\User\UserInterface;
use \Ipol\DPD\API\Client\ClientInterface;
use \Ipol\DPD\API\Client\Factory as ClientFactory;

/**
 * Служба для работы со статусами заказа
 */
class EventTracking implements ServiceInterface
{
	protected string $wdsl = 'https://ws.dpd.ru/services/event-tracking?wsdl';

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
	 * Подтверждает получение статусов
	 *
	 * @param  mixed $docId
	 *
	 * @return array
	 */
	public function confirm(mixed $docId): array
	{
		return $this->client->invoke('confirm', array(
			'docId' => $docId
		));
	}

	/**
	 * Получить все состояния заказа клиента, изменившиеся с момента последнего вызова данного метода
	 *
	 * @param string|null $dateFrom по умолчанию now() - 15 дней
	 * @param string|null $dateTo   по умолчанию now()
	 * @param int|null    $limit    по умолчанию 100
	 *
	 * @return array
	 */
	public function getEvents(?string $dateFrom = null, ?string $dateTo = null, ?int $limit = null): array
	{
		return $this->client->invoke('getEvents', array_filter(array(
			'DATE_TO'       => $dateTo,
			'DATE_FROM'     => $dateFrom,
			'MAX_ROW_COUNT' => $limit,
		)), 'request');
    }
}
