<?php
namespace Ipol\DPD\Config;

interface WriteableConfigInterface extends ConfigInterface
{
    /**
     * Запись значения опции
     *
     * @param string $option Название опции
     * @param mixed  $value  Значение опции
     *
     * @return static
     */
    public function set(string $option, mixed $value): static;
}
