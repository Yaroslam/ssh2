<?php

namespace Yaroslam\SSH2\Session\Commands\Rules;

use Yaroslam\SSH2\Session\Commands\CommandClasses;
use Yaroslam\SSH2\Session\Commands\Exceptions\WorkflowTypeOrderException;

/**
 * Проверяет, что порядок команд в workflow соответствует разрешённым переходам.
 */
class WorkflowValidator
{
    public function __construct(private readonly WorkflowRules $rules) {}

    /**
     * @param  list<CommandClasses>  $workflow
     *
     * @throws WorkflowTypeOrderException
     */
    public function validate(array $workflow): bool
    {
        $rules = $this->rules->getRules();
        for ($i = 0; $i < count($workflow) - 1; $i++) {
            if (! in_array($workflow[$i + 1], $rules[$workflow[$i]->name])) {
                throw new WorkflowTypeOrderException([
                    'prev' => $workflow[$i],
                    'next' => $workflow[$i + 1],
                ]);
            }
        }

        return true;
    }
}
