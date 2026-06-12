<?php

namespace Yaroslam\SSH2\Session\Commands;

use Yaroslam\SSH2\Session\Commands\Traits\HasBody;
use Yaroslam\SSH2\Session\Commands\Traits\HasContext;

abstract class AbstractBlockCommand extends CommandBase
{
    use HasBody;
    use HasContext;

    protected CommandClasses $commandType = CommandClasses::Block;

    public function execution($shell): array
    {
        foreach ($this->body as $command) {
            $this->addToContext($command->execution($shell));
        }

        return $this->getContext();
    }
}
