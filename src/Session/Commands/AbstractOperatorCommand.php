<?php

namespace Yaroslam\SSH2\Session\Commands;

use Yaroslam\SSH2\Session\Commands\Traits\HasBody;
use Yaroslam\SSH2\Session\Commands\Traits\HasContext;

/**
 * Базовый класс операторных команд (if, switch).
 * Выполняет свою команду через CommandExec и предоставляет вывод для ветвления.
 */
abstract class AbstractOperatorCommand extends CommandBase
{
    use HasBody;
    use HasContext;

    protected CommandClasses $commandType = CommandClasses::Operator;

    protected int $timeout;

    /**
     * Выполняет commandText и возвращает stdout для последующей проверки условия.
     *
     * @param resource $shell
     */
    protected function runAndGetOutput($shell): string
    {
        $exec = new CommandExec($this->commandText, timeout: $this->timeout);

        return $exec->execution($shell)['output'];
    }
}
