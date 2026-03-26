<?php
namespace Ipol\DPD\API\Service;

use \Ipol\DPD\API\User\UserInterface;
use \Ipol\DPD\API\Client\ClientInterface;
use \Ipol\DPD\API\Client\Factory as ClientFactory;

/**
 * Служба для работы с наклейками
 */
class LabelPrint implements ServiceInterface
{
	protected string $wdsl = 'https://ws.dpd.ru/services/label-print?wsdl';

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
	 * Формирует файл с наклейками DPD
	 *
	 * @param int    $orderNum      номер заказа
	 * @param int    $parcelsNumber кол-во посылок (наклеек)
	 * @param string $fileFormat    формат итогового файла, по умолчанию PDF
	 * @param string $pageSize      размер страницы, по умолчанию A5
	 *
	 * @return mixed
	 */
	public function createLabelFile(int $orderNum, int $parcelsNumber = 1, string $fileFormat = 'PDF', string $pageSize = 'A5'): mixed
	{
		return $this->client->invoke('createLabelFile', array(
			'fileFormat' => $fileFormat,
			'pageSize'   => $pageSize,
			'order'      => array(
				'orderNum'      => $orderNum,
				'parcelsNumber' => $parcelsNumber
			),
		), 'getLabelFile');
	}
}
