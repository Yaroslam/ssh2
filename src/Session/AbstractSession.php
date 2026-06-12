<?php

namespace Yaroslam\SSH2\Session;

use Yaroslam\SSH2\Session\Connection\ConnectionInterface;
use Yaroslam\SSH2\Session\Connection\Connector;

abstract class AbstractSession
{
    protected Connector $connector;

    /**
     * @param  array<string, mixed>  $connectProperties
     * @param  Connector|null        $connector          если передан — используется как есть (для DI/тестирования)
     */
    public function __construct(
        ConnectionInterface $connectionType,
        array $connectProperties,
        ?Connector $connector = null
    ) {
        $this->connector = $connector ?? new Connector($connectionType, $connectProperties);
        $this->connector->connect();
    }

    abstract public function apply(): mixed;

    abstract public function exec(string $cmdCommand): AbstractSession;

    public function __destruct()
    {
        $this->connector->disconnect();
    }
}
