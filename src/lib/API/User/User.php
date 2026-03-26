<?php
namespace Ipol\DPD\API\User;

use \Ipol\DPD\Config\ConfigInterface;
use \Ipol\DPD\API\Client\ClientInterface;

/**
 * Класс реализует доступ к метода API
 */
class User implements UserInterface
{
	/**
	 * @var array<string, string>
	 */
	public static array $classmap = array(
		'geography'      => '\\Ipol\\DPD\\API\\Service\\Geography',
		'geography_old'  => '\\Ipol\\DPD\\API\\Service\\GeographyOld',
		'calculator'     => '\\Ipol\\DPD\\API\\Service\\Calculator',
		'order'          => '\\Ipol\\DPD\\API\\Service\\Order',
		'label-print'    => '\\Ipol\\DPD\\API\\Service\\LabelPrint',
		'tracking'       => '\\Ipol\\DPD\\API\\Service\\Tracking',
		'tracking-order' => '\\Ipol\\DPD\\API\\Service\\TrackingOrder',
		'event-tracking' => '\\Ipol\\DPD\\API\\Service\\EventTracking',
	);

	/**
	 * @var array<string, static>
	 */
	protected static array $instances = [];

	/**
	 * @var array<string, ClientInterface>
	 */
	protected array $services = [];

	protected string $clientNumber;
	protected string $secretKey;
	protected bool $testMode;
	protected string|false $currency;

	/**
	 * Проверяет наличие данных авторизации к аккаунту
	 *
	 * @param  ConfigInterface $config
	 * @param  string|false    $account
	 * @return bool
	 */
	public static function isActiveAccount(ConfigInterface $config, string|false $account = false): bool
	{
		$testMode = $config->get('IS_TEST');

		$accountLang = $account !== false ? $account : $config->get('API_DEF_COUNTRY');
		$accountLang = $accountLang == 'RU' ? '' : $accountLang;

		if ($testMode) {
			$clientNumber = $config->get(trim('KLIENT_NUMBER_TEST_'. $accountLang, '_'));
			$clientKey    = $config->get(trim('KLIENT_KEY_TEST_'. $accountLang, '_'));
		} else {
			$clientNumber = $config->get(trim('KLIENT_NUMBER_'. $accountLang, '_'));
			$clientKey    = $config->get(trim('KLIENT_KEY_'. $accountLang, '_'));
		}

		return $clientNumber && $clientKey;
	}

	/**
	 * Возвращает инстанс класса по псевдониму
	 *
	 * @param string $alias
	 *
	 * @return static|false
	 */
	public static function getInstanceByAlias(string $alias): static|false
	{
		if (isset(static::$instances[$alias])) {
			return static::$instances[$alias];
		}

		return false;
	}

    /**
	 * Возвращает инстанс класса с параметрами доступа указанными в настройках
	 *
	 * @param  ConfigInterface $config
	 * @param  string|false    $account
	 *
	 * @return static
	 */
	public static function getInstanceByConfig(ConfigInterface $config, string|false $account = false): static
	{
		$accountLang = $account !== false ? $account : $config->get('API_DEF_COUNTRY');
        $accountLang = $accountLang == 'RU' ? '' : $accountLang;

		$testMode = $config->get('IS_TEST');

		if ($testMode) {
			$clientNumber = $config->get(trim('KLIENT_NUMBER_TEST_'. $accountLang, '_'));
			$clientKey    = $config->get(trim('KLIENT_KEY_TEST_'. $accountLang, '_'));
		} else {
			$clientNumber = $config->get(trim('KLIENT_NUMBER_'. $accountLang, '_'));
			$clientKey    = $config->get(trim('KLIENT_KEY_'. $accountLang, '_'));
		}

		$currency = $config->get(trim('KLIENT_CURRENCY_'. $accountLang, '_'), 'RUB');
		$alias    = md5($clientNumber . $clientKey . $testMode);

		if (isset(static::$instances[$alias])) {
			return static::$instances[$alias];
		}

		return new static($clientNumber, $clientKey, $testMode, $currency);
	}

	/**
	 * @param string       $clientNumber номер клиента
	 * @param string       $secretKey    ключ доступа к API
	 * @param bool         $testMode     тестовый режим
	 * @param string|false $currency     используемая валюта в API
	 * @param string|false $alias        псевдоним под которым зарегистрируется текущий инстанс
	 */
	public function __construct(string $clientNumber, string $secretKey, bool $testMode = false, string|false $currency = false, string|false $alias = false)
	{
		$this->clientNumber        = $clientNumber;
		$this->secretKey           = $secretKey;
		$this->testMode            = $testMode;
		$this->currency            = $currency;

		$alias = $alias ?: md5($clientNumber . $secretKey . $testMode);
		static::$instances[$alias] = $this;
	}

	/**
	 * Возвращает номер клиента DPD
	 *
	 * @return string
	 */
	public function getClientNumber(): string
	{
		return $this->clientNumber;
	}

	/**
	 * Возвращает токен авторизации DPD
	 *
	 * @return string
	 */
	public function getSecretKey(): string
	{
		return $this->secretKey;
	}

	/**
	 * Проверяет включен ли режим тестирования
	 *
	 * @return bool
	 */
	public function isTestMode(): bool
	{
		return $this->testMode;
	}

	/**
	 * Возвращает валюту аккаунта
	 *
	 * @return string
	 */
	public function getClientCurrency(): string
	{
		return (string) $this->currency;
	}

	/**
	 * Возвращает конкретную службу API
	 *
	 * @param  string $serviceName имя службы
	 *
	 * @return ClientInterface
	 */
	public function getService(string $serviceName): mixed
	{
		if (isset(static::$classmap[$serviceName])) {
			if (isset($this->services[$serviceName])) {
				return $this->services[$serviceName];
			}

			return $this->services[$serviceName] = new static::$classmap[$serviceName]($this);
		}

		throw new \Exception("Service {$serviceName} not found");
	}

	/**
	 * Конвертирует переданный uri в соответствии с тестовым режимом
	 *
	 * @param string $uri
	 *
	 * @return string
	 */
	public function resolveWsdl(string $uri): string
	{
		if ($this->testMode) {
			return str_replace('ws.dpd.ru', 'wstest.dpd.ru', $uri);
		}

		return $uri;
	}
}
