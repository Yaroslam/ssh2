<?php

namespace Yaroslam\SSH2\Session\Commands;

/**
 * Команда case — выполняется, если вывод switch совпадает с caseStatement
 */
class CommandCase extends AbstractBlockCommand
{
    private string $caseStatement;

    public function __construct(string $caseStatement)
    {
        $this->caseStatement = $caseStatement;
    }

    public function getStatement(): string
    {
        return $this->caseStatement;
    }
}
