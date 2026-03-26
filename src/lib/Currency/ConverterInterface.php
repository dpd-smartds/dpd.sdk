<?php
namespace Ipol\DPD\Currency;

/**
 * Интерфейс конвертера валют
 */
interface ConverterInterface
{
    /**
     * Производит конвертацию валюты
     *
     * @param float  $amount
     * @param string $currencyFrom
     * @param string $currencyTo
     * @param string|null $actualDate
     *
     * @return float
     */
    public function convert(float $amount, string $currencyFrom, string $currencyTo, ?string $actualDate = null): float;
}
