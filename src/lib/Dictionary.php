<?php
namespace Ipol\DPD;

class Dictionary
	implements \ArrayAccess, \Iterator, \Countable
{
	protected array $values = array();

	/**
	 * Creates object.
	 *
	 * @param array|null $values
	 */
	public function __construct(?array $values = null)
	{
		if($values !== null)
		{
			$this->values = $values;
		}
	}

	/**
	 * Returns any variable by its name. Null if variable is not set.
	 *
	 * @param string $name
	 * @return mixed
	 */
	public function get(string $name): mixed
	{
		// this condition a bit faster
		// it is possible to omit array_key_exists here, but for uniformity...
		if (isset($this->values[$name]) || array_key_exists($name, $this->values))
		{
			return $this->values[$name];
		}

		return null;
	}

	public function set(array $values): void
	{
		$this->values = $values;
	}

	public function clear(): void
	{
		$this->values = array();
	}

	/**
	 * Return the current element
	 */
	public function current(): mixed
	{
		return current($this->values);
	}

	/**
	 * Move forward to next element
	 */
	public function next(): void
	{
		next($this->values);
	}

	/**
	 * Return the key of the current element
	 */
	public function key(): mixed
	{
		return key($this->values);
	}

	/**
	 * Checks if current position is valid
	 */
	public function valid(): bool
	{
		return ($this->key() !== null);
	}

	/**
	 * Rewind the Iterator to the first element
	 */
	public function rewind(): void
	{
		reset($this->values);
	}

	/**
	 * Whether a offset exists
	 */
	public function offsetExists(mixed $offset): bool
	{
		return isset($this->values[$offset]) || array_key_exists($offset, $this->values);
	}

	/**
	 * Offset to retrieve
	 */
	public function offsetGet(mixed $offset): mixed
	{
		if (isset($this->values[$offset]) || array_key_exists($offset, $this->values))
		{
			return $this->values[$offset];
		}

		return null;
	}

	/**
	 * Offset to set
	 */
	public function offsetSet(mixed $offset, mixed $value): void
	{
		if($offset === null)
		{
			$this->values[] = $value;
		}
		else
		{
			$this->values[$offset] = $value;
		}
	}

	/**
	 * Offset to unset
	 */
	public function offsetUnset(mixed $offset): void
	{
		unset($this->values[$offset]);
	}

	/**
	 * Count elements of an object
	 */
	public function count(): int
	{
		return count($this->values);
	}

	/**
	 * Returns the values as an array.
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		return $this->values;
	}

	/**
	 * Returns true if the dictionary is empty.
	 * @return bool
	 */
	public function isEmpty(): bool
	{
		return empty($this->values);
	}
}
