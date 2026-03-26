<?php
namespace Ipol\DPD;

/**
 * Класс результата
 */
class Result
{
	protected bool $isSuccess = true;
	protected ErrorCollection $errors;
	protected array $data = array();

	public function __construct()
	{
		$this->errors = new ErrorCollection();
	}

	/**
	 * Returns the result status.
	 *
	 * @return bool
	 */
	public function isSuccess(): bool
	{
		return $this->isSuccess;
	}

	/**
	 * Adds the error.
	 *
	 * @param Error $error
	 */
	public function addError(Error $error): void
	{
		$this->isSuccess = false;
		$this->errors[] = $error;
	}

	/**
	 * Returns an array of Error objects.
	 *
	 * @return Error[]
	 */
	public function getErrors(): array
	{
		return $this->errors->toArray();
	}

	/**
	 * Returns the error collection.
	 *
	 * @return ErrorCollection
	 */
	public function getErrorCollection(): ErrorCollection
	{
		return $this->errors;
	}

	/**
	 * Returns array of strings with error messages
	 *
	 * @return array
	 */
	public function getErrorMessages(): array
	{
		$messages = array();

		foreach($this->getErrors() as $error)
			$messages[] = $error->getMessage();

		return $messages;
	}

	/**
	 * Adds array of Error objects
	 *
	 * @param Error[] $errors
	 */
	public function addErrors(array $errors): void
	{
		$this->isSuccess = false;
		$this->errors->add($errors);
	}

	/**
	 * Sets data of the result.
	 * @param array $data
	 */
	public function setData(array $data): void
	{
		$this->data = $data;
	}

	/**
	 * Returns data array saved into the result.
	 * @return array
	 */
	public function getData(): array
	{
		return $this->data;
	}
}
