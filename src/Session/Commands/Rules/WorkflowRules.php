<?php

namespace Yaroslam\SSH2\Session\Commands\Rules;

use Yaroslam\SSH2\Session\Commands\CommandClasses;

/**
 * Допустимые переходы между типами команд в workflow.
 * Ключ — текущий тип, значение — разрешённые следующие типы.
 */
class WorkflowRules
{
    /** @return array<string, list<CommandClasses>> */
    public function getRules(): array
    {
        return [
            'Single' => [CommandClasses::Single, CommandClasses::None, CommandClasses::Operator, CommandClasses::Block],
            'Operator' => [CommandClasses::Block],
            'Block' => [CommandClasses::Operator, CommandClasses::Single, CommandClasses::Block],
            'None' => [CommandClasses::Block, CommandClasses::Operator, CommandClasses::Single, CommandClasses::None],
        ];
    }
}
