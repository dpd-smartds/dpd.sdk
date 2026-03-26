<?php
namespace Ipol\DPD\API\Service;

use \Ipol\DPD\API\User\UserInterface;
use \Ipol\DPD\API\Client\ClientInterface;
use \Ipol\DPD\API\Client\Factory as ClientFactory;

/**
 * Служба для работы со статусами заказа
 */
class Tracking implements ServiceInterface
{
	protected string $wdsl = 'https://ws.dpd.ru/services/tracing?wsdl';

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
	 * Возвращает трекинг статусы
	 *
	 * @return array
	 */
	public function getStatesByClient(): array
	{
		return $this->client->invoke('getStatesByClient');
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
}
