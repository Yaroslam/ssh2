<?php

namespace Yaroslam\SSH2\Session\Commands;

/**
 * Записывает команду в shell и читает весь вывод до закрытия потока.
 * Добавляет суффикс для получения exit code командой echo.
 */
class ShellOutputReader
{
    public const COMMAND_SUFFIX = ';echo -e "\n$?"';

    /** @param resource $shell */
    public function read($shell, string $command, int $timeout): string
    {
        fwrite($shell, $command.self::COMMAND_SUFFIX.PHP_EOL);
        sleep($timeout);
        $output = '';
        while ($line = fgets($shell)) {
            $output .= $line."\n";
        }

        return $output;
    }
}
