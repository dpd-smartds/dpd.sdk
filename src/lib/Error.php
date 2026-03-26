<?php
namespace Ipol\DPD;

class Error
{
	protected int|string $code;
	protected string $message;

	/**
	 * Creates a new Error.
	 * @param string $message Message of the error.
	 * @param int|string $code Code of the error.
	 */
	public function __construct(string $message, int|string $code = 0)
	{
		$this->message = $message;
		$this->code = $code;
	}

	/**
	 * Returns the code of the error.
	 * @return int|string
	 */
	public function getCode(): int|string
	{
		return $this->code;
	}

	/**
	 * Returns the message of the error.
	 * @return string
	 */
	public function getMessage(): string
	{
		return $this->message;
	}

	public function __toString(): string
	{
		return $this->getMessage();
	}
}
