<?php

namespace Yaroslam\SSH2\Session\Commands;

use Yaroslam\SSH2\Logging\SessionLogger;
use Yaroslam\SSH2\Session\Commands\Traits\HasBody;
use Yaroslam\SSH2\Session\Commands\Traits\HasContext;

/**
 * Класс else команды, тело котрой выполняется, если не выполняется условие CommandIf
 */
class CommandElse extends CommandBase
{
    use HasBody;
    use HasContext;

    /**
     * @var CommandClasses тип команды
     */
    protected CommandClasses $commandType = CommandClasses::Block;

    /**
     * Выполняет все команды в своем теле
     *
     * @api
     */
    public function execution($shell, ?SessionLogger $logger = null): array
    {
        $logger?->beginCommand('else');
        foreach ($this->body as $command) {
            $this->addToContext($command->execution($shell, $logger));
        }
        $logger?->endCommand();

        return $this->getContext();
    }
}
