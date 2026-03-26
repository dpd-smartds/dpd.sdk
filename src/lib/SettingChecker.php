<?php namespace Ipol\DPD;

class SettingChecker
{
    protected static ?self $instance = null;

    public static function getInstance(): static
    {
        return self::$instance ?? self::$instance = new self();
    }

    public function getTests(): array
    {
        return [
            'version' => [
                'title' => 'Версия PHP',
                'desc'  => 'Требуется версия php 5.6 и выше',
                'valid' => '5.6',
            ],

            'executionTime' => [
                'title' => 'max_execution_time',
                'desc'  => 'Для работы модуля требуется, чтобы он мог корректно определить максимальное время выполнения скриптов. За это отвечает параметр <a href="https://www.php.net/manual/ru/info.configuration.php#ini.max-execution-time" target="_blank">max_execution_time</a>.',
                'valid' => 'Установлен',
            ],

            'socketTimeout' => [
                'title' => 'default_socket_timeout',
                'desc'  => 'Для работы модуля требуется чтобы значение времени ожидания для потоков, использующих сокеты выделяемой памяти было более 600 секунд. За это отвечает параметр <a href="https://www.php.net/manual/ru/filesystem.configuration.php#ini.default-socket-timeout" target="_blank">default_socket_timeout</a>',
                'valid' => '600',
            ],

            'memoryLimit' => [
                'title' => 'memory_limit',
                'desc'  => 'Для работы модуля требуется 512М выделяемой памяти. За это отвечает параметр <a href="https://www.php.net/manual/ru/ini.core.php#ini.memory-limit" target="_blank">memory_limit</a>',
                'valid' => '512M',
            ],

            'soap' => [
                'title' => 'Поддержка SOAP',
                'desc'  => 'Для работы модуля требуется установленное расширение <a href="https://www.php.net/manual/ru/book.soap.php" target="_blank">PHP-SOAP</a> и доступен класс <a href="https://www.php.net/manual/ru/class.soapclient.php" target="_blank">\SoapClient</a>',
                'valid' => 'Да',
            ],

            'externalLink' => [
                'title' => 'Есть доступ к внешним ресурсам',
                'desc'  => 'Для работы модуля необходимо чтобы запросы на внешние ресурсы не приводили к ошибкам. В случае проблем необходимо обратиться к хостеру.',
                'valid' => 'Да',
            ]
        ];
    }

    public function getVersionValue(): string        { return phpversion(); }
    public function testVersionValue(): bool         { return version_compare(PHP_VERSION, '5.6') >= 0; }

    public function getExecutionTimeValue(): string  { return ini_get('max_execution_time'); }
    public function testExecutionTimeValue(): bool   { return ini_get('max_execution_time') != ''; }

    public function getMemoryLimitValue(): string    { return ini_get('memory_limit'); }
    public function testMemoryLimitValue(): bool     { return (int) ini_get('memory_limit') >= 512; }

    public function getSocketTimeoutValue(): int     { return (int) ini_get('default_socket_timeout'); }
    public function testSocketTimeoutValue(): bool   { return (int) ini_get('default_socket_timeout') >= 600; }

    public function getSoapValue(): string           { return class_exists('\SoapClient') && extension_loaded('soap') ? 'Да' : 'Нет'; }
    public function testSoapValue(): bool            { return class_exists('\SoapClient') && extension_loaded('soap'); }

    public function getExternalLinkValue(): string   { return simplexml_load_string(file_get_contents('https://ws.dpd.ru/services/calculator2?wsdl')) !== false ? 'Да' : 'Нет'; }
    public function testExternalLinkValue(): bool    { return simplexml_load_string(file_get_contents('https://ws.dpd.ru/services/calculator2?wsdl')) !== false; }

    public function getValue(string $testName): mixed
    {
        $method = 'get'. ucfirst($testName) .'Value';

        return method_exists($this, $method)
            ? call_user_func([$this, $method])
            : null
        ;
    }

    public function checkTest(string $testName): ?bool
    {
        $method = 'test'. ucfirst($testName) .'Value';

        return method_exists($this, $method)
            ? call_user_func([$this, $method])
            : null
        ;
    }

    public function itOkay(): bool
    {
        $tests = $this->getTests();

        foreach($tests as $test => $data) {
            if ($this->checkTest($test) !== true) {
                return false;
            }
        }

        return true;
    }

    public function print(): string
    {
        $body = '';

        $tests = $this->getTests();
        foreach($tests as $test => $data) {
            $checked = $this->checkTest($test);
            $value   = $this->getValue($test);

            $body .= ''
                . '<tr>'
                . ' <td class="e">'. $data['title'] .'</td>'
                . ' <td class="v">'. $data['valid'] .'</td>'
                . ' <td class="v"><p class="'. ($checked ? 'green' : 'red') .'">'. $value .'</p></td>'
                . ' <td class="m">'. $data['desc'] .'</td>'
                . '</tr>'
            ;
        }

        return str_replace('#BODY#', $body, file_get_contents(__DIR__ .'/../../data/server-settings.tpl.html'));
    }
}
