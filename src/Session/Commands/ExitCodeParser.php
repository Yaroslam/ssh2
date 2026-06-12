<?php

namespace Yaroslam\SSH2\Session\Commands;

use Yaroslam\SSH2\Session\Commands\Exceptions\ExitCodeException;
use Yaroslam\SSH2\Session\Commands\Exceptions\ExitCodeNotFoundException;

/**
 * Разбирает сырой вывод shell-команды: извлекает exit code и очищает вывод.
 */
class ExitCodeParser
{
    private const PATTERN = "#^(.*)\n(0|-?[1-9][0-9]*).*\n#s";

    /**
     * @return array{command: string, exit_code: string, output: string}
     *
     * @throws ExitCodeNotFoundException
     * @throws ExitCodeException
     */
    public function parse(string $rawOutput, string $command): array
    {
        if (! preg_match(self::PATTERN, $rawOutput, $matches)) {
            throw new ExitCodeNotFoundException($command);
        }

        if ($matches[2] !== '0') {
            throw new ExitCodeException($matches[2], $command);
        }

        $echoedCommand = $command.ShellOutputReader::COMMAND_SUFFIX.PHP_EOL;

        return [
            'command' => $command,
            'exit_code' => $matches[2],
            'output' => str_replace($echoedCommand, '', $matches[1]),
        ];
    }
}
