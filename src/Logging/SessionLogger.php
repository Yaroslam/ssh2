<?php

namespace Yaroslam\SSH2\Logging;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

/**
 * Обертка над Monolog, инкапсулирующая логику логирования работы сессии.
 *
 * В зависимости от выбранного режима ({@see Mode}) формирует разный по детальности лог:
 *  - В режиме {@see Mode::Dev} ведется расширенный лог, в который выводится все дерево вызовов команд.
 *  - В режиме {@see Mode::Prod} расширенный лог отключен, фиксируются только ключевые события (info/error).
 */
class SessionLogger
{
    /**
     * @var LoggerInterface PSR-3 совместимый логгер, в который пишутся сообщения
     */
    private LoggerInterface $logger;

    /**
     * @var Mode текущий режим работы
     */
    private Mode $mode;

    /**
     * @var int текущая глубина дерева вызовов команд, используется для отступов в расширенном логе
     */
    private int $depth = 0;

    /**
     * Конструктор класса
     *
     * @param  Mode  $mode режим работы, по умолчанию {@see Mode::Prod}
     * @param  string  $logTarget путь к файлу лога или поток (например, php://stdout), по умолчанию php://stdout
     * @param  LoggerInterface|null  $logger готовый PSR-3 логгер. Если передан, используется он, иначе создается Monolog с уровнем, зависящим от режима
     */
    public function __construct(Mode $mode = Mode::Prod, string $logTarget = 'php://stdout', ?LoggerInterface $logger = null)
    {
        $this->mode = $mode;
        if ($logger !== null) {
            $this->logger = $logger;

            return;
        }
        $level = $mode === Mode::Dev ? Level::Debug : Level::Info;
        $monolog = new Logger('ssh2');
        $monolog->pushHandler(new StreamHandler($logTarget, $level));
        $this->logger = $monolog;
    }

    /**
     * Возвращает текущий режим работы
     *
     * @api
     */
    public function getMode(): Mode
    {
        return $this->mode;
    }

    /**
     * Возвращает внутренний PSR-3 логгер
     *
     * @api
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Логирует информационное сообщение
     *
     * @api
     *
     * @param  array<string, mixed>  $context дополнительный контекст сообщения
     */
    public function info(string $message, array $context = []): void
    {
        $this->logger->info($message, $context);
    }

    /**
     * Логирует сообщение об ошибке
     *
     * @api
     *
     * @param  array<string, mixed>  $context дополнительный контекст сообщения
     */
    public function error(string $message, array $context = []): void
    {
        $this->logger->error($message, $context);
    }

    /**
     * Логирует отладочное сообщение. В режиме {@see Mode::Prod} не записывается.
     *
     * @api
     *
     * @param  array<string, mixed>  $context дополнительный контекст сообщения
     */
    public function debug(string $message, array $context = []): void
    {
        if ($this->mode !== Mode::Dev) {
            return;
        }
        $this->logger->debug($message, $context);
    }

    /**
     * Фиксирует вход в исполнение команды и углубляет дерево вызовов на один уровень.
     *
     * Запись попадает в лог только в режиме {@see Mode::Dev} и формирует расширенный лог
     * со всем деревом вызовов команд. Каждый вызов должен иметь парный {@see SessionLogger::endCommand()}.
     *
     * @api
     *
     * @param  string  $name название команды
     * @param  string|null  $detail дополнительная информация о команде (например, текст команды)
     */
    public function beginCommand(string $name, ?string $detail = null): void
    {
        if ($this->mode !== Mode::Dev) {
            return;
        }
        $prefix = $this->depth > 0 ? str_repeat('│  ', $this->depth - 1).'├─ ' : '';
        $message = $prefix.$name.($detail !== null && $detail !== '' ? ': '.$detail : '');
        $this->logger->debug($message);
        $this->depth++;
    }

    /**
     * Фиксирует выход из исполнения команды и поднимает дерево вызовов на один уровень вверх.
     *
     * @api
     */
    public function endCommand(): void
    {
        if ($this->mode !== Mode::Dev) {
            return;
        }
        $this->depth = max(0, $this->depth - 1);
    }
}
