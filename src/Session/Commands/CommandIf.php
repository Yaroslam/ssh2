<?php

namespace Yaroslam\SSH2\Session\Commands;

/**
 * Оператор if: выполняет команду, проверяет совпадение вывода с паттерном,
 * затем вызывает ветку then или else.
 */
class CommandIf extends AbstractOperatorCommand
{
    private string $ifStatement;

    private bool $ifResult;

    public function __construct(string $cmdText, string $ifStatement, int $timeout = 2)
    {
        $this->commandText = $cmdText;
        $this->ifStatement = $ifStatement;
        $this->timeout = $timeout;
    }

    /**
     * @throws Exceptions\ExitCodeException
     * @throws Exceptions\ExitCodeNotFoundException
     */
    public function execution($shell): array
    {
        $output = $this->runAndGetOutput($shell);
        $this->addToContext($output);

        if (preg_match("/{$this->ifStatement}/", $output)) {
            $this->ifResult = true;
            $this->addToContext($this->body['then']->execution($shell));
        } else {
            $this->ifResult = false;
            $this->addToContext($this->body['else']->execution($shell));
        }

        return $this->getContext();
    }

    /**
     * Добавляет ветку then или else в тело оператора.
     * Использует именованный слот вместо числового индекса из HasBody::addToBody().
     *
     * @param  string  $thenOrElse  'then' или 'else'
     */
    public function addBranch(CommandBase $command, string $thenOrElse): void
    {
        $this->body[$thenOrElse] = $command;
    }
}
