<?php

namespace Yaroslam\SSH2\Session\Commands;

/**
 * Оператор switch: выполняет команду, проверяет каждый case на совпадение с выводом.
 */
class CommandSwitch extends AbstractOperatorCommand
{
    private bool $breakable;

    public function __construct(string $cmdText, bool $breakable = true, int $timeout = 2)
    {
        $this->commandText = $cmdText;
        $this->timeout = $timeout;
        $this->breakable = $breakable;
    }

    /**
     * @throws Exceptions\ExitCodeException
     * @throws Exceptions\ExitCodeNotFoundException
     */
    public function execution($shell): array
    {
        $output = $this->runAndGetOutput($shell);
        $this->addToContext($output);

        foreach ($this->body as $case) {
            /** @var CommandCase $case */
            if (preg_match('/'.$case->getStatement().'/', $output)) {
                $this->addToContext($case->execution($shell));
                if ($this->breakable) {
                    return $this->getContext();
                }
            }
        }

        return $this->getContext();
    }
}
