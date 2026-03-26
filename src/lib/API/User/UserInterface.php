<?php
namespace Ipol\DPD\API\User;

/**
 * Интерфейс соединения с API
 */
interface UserInterface
{
    /**
     * Возвращает номер клиента
     *
     * @return string
     */
    public function getClientNumber(): string;

    /**
     * Возвращает ключ авторизации к API
     *
     * @return string
     */
    public function getSecretKey(): string;

    /**
     * Возвращает включен ли тестовый режим
     *
     * @return bool
     */
    public function isTestMode(): bool;

    /**
     * Возвращает валюту аккаунта
     *
     * @return string
     */
    public function getClientCurrency(): string;

    /**
     * Возвращает сервис для работы со службой по ее имени
     *
     * @param string $serviceName
     * @return \Ipol\DPD\API\Client\ClientInterface
     */
    public function getService(string $serviceName): mixed;

    /**
     * Корректирует адрес wdsl
     *
     * @param string $uri
     * @return string
     */
    public function resolveWsdl(string $uri): string;
}
