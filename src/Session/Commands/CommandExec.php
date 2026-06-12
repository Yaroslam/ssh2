<?php

namespace Yaroslam\SSH2\Session\Commands;

use Yaroslam\SSH2\Session\Commands\Exceptions\ExitCodeException;
use Yaroslam\SSH2\Session\Commands\Exceptions\ExitCodeNotFoundException;

/**
 * Выполняет одиночную shell-команду и возвращает её вывод и exit code.
 */
class CommandExec extends CommandBase
{
    protected CommandClasses $commandType = CommandClasses::Single;

    private bool $needProof;

    private int $timeout;

    public function __construct(string $cmdText, bool $needProf = true, int $timeout = 4)
    {
        $this->commandText = $cmdText;
        $this->needProof = $needProf;
        $this->timeout = $timeout;
    }

    /**
     * @return array{command?: string, exit_code?: string, output?: string}
     *
     * @throws ExitCodeException
     * @throws ExitCodeNotFoundException
     */
    public function execution($shell): array
    {
        $rawOutput = (new ShellOutputReader())->read($shell, $this->commandText, $this->timeout);

        if (! $this->needProof) {
            return [];
        }

        return (new ExitCodeParser())->parse($rawOutput, $this->commandText);
    }
}
