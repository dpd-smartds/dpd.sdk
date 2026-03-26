<?php
namespace Ipol\DPD\DB;

use \Ipol\DPD\Utils;

/**
 * Класс модели таблицы
 * Каждый экземпляр класса - одна строка из таблицы
 *
 * К значениям полей можно обратиться двумя способами
 *
 * - как к св-ву объекта, в этом случае перед чтением/записи св-ва
 *   будет произведен поиск метода setPopertyName/getPropertyName
 *   и если они есть они будут вызваны и возвращен результат этого вызова
 *
 * - как к массиву, в этом случае данные будут записаны/возвращены как есть
 */
#[\AllowDynamicProperties]
class Model implements \ArrayAccess
{
	/**
	 * Поля записи
	 * @var array|false
	 */
	protected array|false $fields = false;

	/**
	 * @var \Ipol\DPD\DB\TableInterface
	 */
	protected TableInterface $table;

	/**
	 * @return \Ipol\DPD\DB\TableInterface
	 */
	public function getTable(): TableInterface
	{
		return $this->table;
	}

	/**
	 * Конструктор класса
	 *
	 * @param TableInterface $table
	 * @param mixed          $id    ID или массив полей сущности
	 */
	public function __construct(TableInterface $table, mixed $id = false)
	{
		$this->table  = $table;
		$this->fields = $table->getFields();

		$this->load($id);
	}

	/**
	 * Получает поля сущности из БД
	 *
	 * @param  mixed $id ID или массив полей сущности
	 *
	 * @return bool
	 */
	public function load(mixed $id): bool
	{
		if (!$id) {
			return false;
		}

		$data = is_array($id)
			? $id
			: $this->getTable()->findFirst($id)
		;

		if (!$data) {
			return false;
		}

		$this->fields = $data;
		$this->afterLoad();

		return true;
	}

	/**
	 * Вызывается после получения полей сущности из БД
	 *
	 * @return void
	 */
	public function afterLoad(): void
	{}

	/**
	 * Добавляет запись в таблицу
	 *
	 * @return int|false
	 */
	public function insert(): int|false
	{
		if ($this->id) {
			throw new \Exception('Record is exists');
		}

		$ret = $this->getTable()->add($this->fields);

		if ($ret) {
			$this->id = $ret;
		}

		return $ret;
	}

	/**
	 * Обновляет запись в таблице
	 *
	 * @return bool
	 */
	public function update(): bool
	{
		if (!$this->id) {
			throw new \Exception('Record is not exists');
		}

		$ret = $this->getTable()->update($this->id, $this->fields);

		return $ret;
	}

	/**
	 * Сохраняет запись вне зависимости от ее состояния
	 *
	 * @return bool|int
	 */
	public function save(): bool|int
	{
		if ($this->id) {
			return $this->update();
		}

		return $this->insert();
	}

	/**
	 * Удаляет запись из таблицы
	 *
	 * @return bool
	 */
	public function delete(): bool
	{
		if (!$this->id) {
			throw new \Exception('Record is not exists');
		}

		$ret = $this->getTable()->delete($this->id);

		if ($ret) {
			$this->id = null;
		}

		return $ret;
	}

	/**
	 * Возвращает представление записи в виде массива
	 *
	 * @return array
	 */
	public function getArrayCopy(): array
	{
		return $this->fields;
	}

	/**
	 * Проверяет существование св-ва
	 *
	 * @param  string  $prop
	 * @return bool
	 */
	public function __isset(string $prop): bool
	{
		$prop = Utils::camelCaseToUnderScore($prop);

		return array_key_exists($prop, $this->fields);
	}

	/**
	 * Удаляет св-во сущности
	 *
	 * @param string $prop
	 *
	 * @return void
	 */
	public function __unset(string $prop): void
	{
		throw new \Exception("Can\'t be removed property {$prop}");
	}

	/**
	 * Получает значение св-ва сущности
	 *
	 * @param  string $prop
	 *
	 * @return mixed
	 */
	public function __get(string $prop): mixed
	{
		$method = 'get'. Utils::UnderScoreToCamelCase($prop, true);
		if (method_exists($this, $method)) {
			return $this->$method();
		}

		$prop = Utils::camelCaseToUnderScore($prop);
		if (!$this->__isset($prop)) {
			throw new \Exception("Missing property {$prop}");
		}

		return $this->fields[$prop];
	}

	/**
	 * Задает значение св-ва сущности
	 *
	 * @param string $prop
	 * @param mixed  $value
	 *
	 * @return void
	 */
	public function __set(string $prop, mixed $value): void
	{
		$method = 'set'. Utils::UnderScoreToCamelCase($prop, true);
		if (method_exists($this, $method)) {
			$this->$method($value);
			return;
		}

		$prop = Utils::camelCaseToUnderScore($prop);
		if (!$this->__isset($prop)) {
			throw new \Exception("Missing property {$prop}");
		}

		$this->fields[$prop] = $value;
	}

	/**
	 * @param mixed $prop
	 *
	 * @return bool
	 */
	public function offsetExists(mixed $prop): bool
	{
		return $this->__isset($prop);
	}

	/**
	 * @param mixed $prop
	 *
	 * @return void
	 */
	public function offsetUnset(mixed $prop): void
	{
		throw new \Exception("Can\'t be removed property {$prop}");
	}

	/**
	 * @param mixed $prop
	 *
	 * @return mixed
	 */
	public function offsetGet(mixed $prop): mixed
	{
		if (!$this->offsetExists($prop)) {
			throw new \Exception("Missing property {$prop}");
		}

		return $this->fields[$prop];
	}

	/**
	 * @param mixed $prop
	 * @param mixed $value
	 *
	 * @return void
	 */
	public function offsetSet(mixed $prop, mixed $value): void
	{
		if (!$this->offsetExists($prop)) {
			throw new \Exception("Missing property {$prop}");
		}

		$this->fields[$prop] = $value;
	}
}
