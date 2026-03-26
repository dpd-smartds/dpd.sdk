<?php
namespace Ipol\DPD\DB;

/**
 * Интерфейс работы с таблицой БД
 */
interface TableInterface
{
    /**
     * Возвращает соединение ассоциированное с таблицей
     *
     * @return \Ipol\DPD\DB\ConnectionInterface
     */
    public function getConnection(): ConnectionInterface;

    /**
     * Возвращает инстанс PDO
     *
     * @return \PDO
     */
    public function getPDO(): \PDO;

    /**
     * Возвращает имя таблицы
     *
     * @return string
     */
    public function getTableName(): string;

    /**
     * Возвращает имя класса модели
     *
     * @return string
     */
    public function getModelClass(): string;

    /**
     * Возвращает набор полей таблицы
     * [
     *  fieldName => defaultValue
     * ]
     *
     * @return array
     */
    public function getFields(): array;

    /**
     * Добавление записи
     *
     * @param array $values
     *
     * @return int|false
     */
    public function add(array $values): int|false;

    /**
     * Обновление записи
     *
     * @param int   $id
     * @param array $values
     *
     * @return bool
     */
    public function update(int $id, array $values): bool;

    /**
     * Удаление записи
     *
     * @param int $id
     *
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Выборка записей
     *
     * $parms = "id = 1" or
     * $parms = [
     *  'select' => '*',
     *  'where'  => 'id = :id',
     *  'order'  => 'id asc',
     *  'limit'  => '0,1',
     *  'bind'   => [':id' => 1]
     * ]
     *
     * @param string|array $parms
     *
     * @return \PDOStatement|false
     */
    public function find(string|array $parms = []): \PDOStatement|false;

    /**
     * Выборка одной записи, псевдномим над find([limit => 0,1])
     *
     * @param int|string|array $parms
     *
     * @return array|false
     */
    public function findFirst(int|string|array $parms = []): array|false;

    /**
     * Проверка и создание таблицы по необходимости
     *
     * @return void
     */
    public function checkTableSchema(): void;
}
