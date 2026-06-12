<?php

namespace Yaroslam\SSH2\Session;

use Yaroslam\SSH2\Session\Commands\AbstractBlockCommand;
use Yaroslam\SSH2\Session\Commands\CommandCase;
use Yaroslam\SSH2\Session\Commands\CommandClasses;
use Yaroslam\SSH2\Session\Commands\CommandElse;
use Yaroslam\SSH2\Session\Commands\CommandExec;
use Yaroslam\SSH2\Session\Commands\CommandFor;
use Yaroslam\SSH2\Session\Commands\CommandIf;
use Yaroslam\SSH2\Session\Commands\CommandSwitch;
use Yaroslam\SSH2\Session\Commands\CommandThen;
use Yaroslam\SSH2\Session\Commands\Exceptions\WorkflowTypeOrderException;
use Yaroslam\SSH2\Session\Commands\Rules\WorkflowRules;
use Yaroslam\SSH2\Session\Commands\Rules\WorkflowValidator;
use Yaroslam\SSH2\Helpers\ArrayHelper;

/**
 * Сессия с сохранением состояния: поддерживает полный DSL (if/else/switch/for/functions).
 */
class ChainSession extends AbstractSession
{
    /** @var array глобальный контекст выполнения */
    private array $chainContext;

    /** @var resource|false ssh2 shell ресурс */
    private $shell;

    /** @var array массив, хранящий все записанные в цепочку команды */
    private array $chainCommands;

    /** @var AbstractBlockCommand|CommandFor последний открытый блок */
    private AbstractBlockCommand|CommandFor $lastCommand;

    /** @var int текущий уровень вложенности */
    private int $deepLevel;

    /** @var string ключ текущего оператора в operatorsGraph */
    private string $currOperator;

    /** @var array<string, CommandIf|CommandSwitch> список операторов по ключу */
    public array $operatorsGraph;

    /** @var array<string, AbstractBlockCommand|CommandFor> список блоков по ключу */
    public array $blockGraph;

    /** @var string ключ текущего блока */
    private string $currBlock;

    private int $globalCaseCounter;
    private int $globalForCounter;
    private int $globalIfCounter;
    private int $globalThenCounter;
    private int $globalElseCounter;
    private int $globalSwitchCounter;

    /** @var array<int, string> стек ключей открытых блоков */
    private array $blockStack;

    /** @var list<CommandClasses> список типов команд в порядке добавления */
    private array $workFlowTypes;

    /** @var array массив сохраненных функций */
    private array $functions;

    // ─── Инициализация ────────────────────────────────────────────────────────

    /**
     * Инициализирует сессию.
     *
     * @param  bool  $withFakeStart  если true — отправляет фиктивную команду для сброса
     *                               приветственных сообщений SSH
     */
    public function initChain(bool $withFakeStart = true): ChainSession
    {
        $this->shell = ssh2_shell($this->connector->getSsh2Connect());
        if ($withFakeStart) {
            $this->fakeStart();
        }
        $this->resetState();

        return $this;
    }

    /**
     * Сбрасывает все поля состояния до начальных значений.
     */
    private function resetState(): void
    {
        $this->deepLevel = 0;
        $this->operatorsGraph = [];
        $this->blockGraph = [];
        $this->workFlowTypes = [];
        $this->functions = [];
        $this->chainContext = [];
        $this->chainCommands = [];
        $this->globalCaseCounter = 0;
        $this->globalForCounter = 0;
        $this->globalIfCounter = 0;
        $this->globalThenCounter = 0;
        $this->globalElseCounter = 0;
        $this->globalSwitchCounter = 0;
        $this->currOperator = '';
        $this->blockStack = [];
    }

    /**
     * Выполняет фиктивную команду для очистки стартовых сообщений SSH.
     *
     * @internal
     */
    private function fakeStart(): void
    {
        $this->resetState();
        $this->exec('echo start', false)->apply();
    }

    /**
     * Сбрасывает сессию до начального состояния.
     */
    public function resetSession(): void
    {
        $this->shell = null;
        $this->resetState();
    }

    // ─── Вспомогательные методы управления состоянием ────────────────────────

    /**
     * Регистрирует блок в стеке и графе блоков, увеличивает уровень вложенности.
     */
    private function registerBlock(AbstractBlockCommand $command, string $blockKey): void
    {
        $this->lastCommand = $command;
        $this->currBlock = $blockKey;
        $this->blockStack[] = $blockKey;
        $this->blockGraph[$blockKey] = $command;
        $this->deepLevel += 1;
        $this->workFlowTypes[] = $command->getCommandType();
    }

    /**
     * Закрывает текущий блок: уменьшает уровень вложенности, снимает со стека.
     * Возвращает ключ закрытого блока.
     */
    private function closeBlock(): string
    {
        $this->deepLevel -= 1;
        $lastBlock = array_pop($this->blockStack);
        $this->currBlock = $this->blockStack === [] ? '' : $this->blockStack[array_key_last($this->blockStack)];

        return $lastBlock;
    }

    /**
     * Возвращает currOperator к предыдущему оператору в operatorsGraph.
     */
    private function navigateToPrevOperator(): void
    {
        $prev = ArrayHelper::getPrevKey($this->operatorsGraph, $this->currOperator);
        $this->currOperator = $prev ?: $this->currOperator;
    }

    // ─── DSL команды ──────────────────────────────────────────────────────────

    /**
     * Добавляет exec команду в цепочку.
     *
     * @param  bool  $needProof  проверять exit code
     * @param  int   $timeout    задержка перед выполнением (сек)
     */
    public function exec(string $cmdCommand, bool $needProof = true, int $timeout = 4): ChainSession
    {
        $execCommand = new CommandExec($cmdCommand, $needProof, $timeout);
        if ($this->deepLevel == 0) {
            $this->chainCommands[] = $execCommand;
        } else {
            $this->blockGraph[$this->currBlock]->addToBody($execCommand);
        }
        $this->workFlowTypes[] = $execCommand->getCommandType();

        return $this;
    }

    /**
     * Добавляет оператор if в цепочку.
     *
     * @param  string  $ifStatement  regex-паттерн для проверки вывода команды
     */
    public function if(string $cmdCommand, string $ifStatement): ChainSession
    {
        $newIf = new CommandIf($cmdCommand, $ifStatement);
        if ($this->deepLevel == 0) {
            $this->chainCommands[] = $newIf;
        } else {
            $this->lastCommand->addToBody($newIf);
        }
        $this->deepLevel += 1;
        $this->globalIfCounter += 1;
        $this->currOperator = $this->deepLevel.'.if.'.$this->globalIfCounter;
        $this->operatorsGraph[$this->currOperator] = $newIf;
        $this->workFlowTypes[] = $newIf->getCommandType();

        return $this;
    }

    public function endIf(): ChainSession
    {
        $this->deepLevel -= 1;
        $this->navigateToPrevOperator();
        $this->workFlowTypes[] = CommandClasses::None;

        return $this;
    }

    public function then(): ChainSession
    {
        $this->globalThenCounter += 1;
        $this->registerBlock(
            new CommandThen(),
            $this->deepLevel.'.then.'.$this->globalThenCounter
        );

        return $this;
    }

    public function endThen(): ChainSession
    {
        $lastBlock = $this->closeBlock();
        /** @var CommandIf $operator */
        $operator = $this->operatorsGraph[$this->currOperator];
        $operator->addBranch($this->blockGraph[$lastBlock], 'then');
        $this->workFlowTypes[] = CommandClasses::None;

        return $this;
    }

    public function else(): ChainSession
    {
        $this->globalElseCounter += 1;
        $this->registerBlock(
            new CommandElse(),
            $this->deepLevel.'.else.'.$this->globalElseCounter
        );

        return $this;
    }

    public function endElse(): ChainSession
    {
        $lastBlock = $this->closeBlock();
        /** @var CommandIf $operator */
        $operator = $this->operatorsGraph[$this->currOperator];
        $operator->addBranch($this->blockGraph[$lastBlock], 'else');
        $this->workFlowTypes[] = CommandClasses::None;

        return $this;
    }

    /**
     * Добавляет оператор for в цепочку.
     *
     * @param  int  $start  начальное значение счётчика
     * @param  int  $stop   конечное значение счётчика (не включается)
     * @param  int  $step   шаг
     */
    public function for(int $start, int $stop, int $step = 1): ChainSession
    {
        $newFor = new CommandFor($start, $stop, $step);
        if ($this->deepLevel == 0) {
            $this->chainCommands[] = $newFor;
        } else {
            $this->lastCommand->addToBody($newFor);
        }
        $this->lastCommand = $newFor;
        $this->globalForCounter += 1;
        $this->currBlock = $this->deepLevel.'.for.'.$this->globalForCounter;
        $this->deepLevel += 1;
        $this->blockStack[] = $this->currBlock;
        $this->blockGraph[$this->currBlock] = $this->lastCommand;
        $this->workFlowTypes[] = $newFor->getCommandType();

        return $this;
    }

    public function endFor(): ChainSession
    {
        $this->closeBlock();
        $this->workFlowTypes[] = CommandClasses::None;

        return $this;
    }

    /**
     * Добавляет оператор switch в цепочку.
     *
     * @param  bool  $breakable  остановить проверку после первого совпадения case
     * @param  int   $timeout    задержка перед выполнением (сек)
     */
    public function switch(string $cmdCommand, bool $breakable = true, int $timeout = 4): ChainSession
    {
        $newSwitch = new CommandSwitch($cmdCommand, $breakable, $timeout);
        if ($this->deepLevel == 0) {
            $this->chainCommands[] = $newSwitch;
        } else {
            $this->lastCommand->addToBody($newSwitch);
        }
        $this->deepLevel += 1;
        $this->globalSwitchCounter += 1;
        $this->currOperator = $this->deepLevel.'.switch.'.$this->globalSwitchCounter;
        $this->operatorsGraph[$this->currOperator] = $newSwitch;
        $this->workFlowTypes[] = $newSwitch->getCommandType();

        return $this;
    }

    public function endSwitch(): ChainSession
    {
        $this->deepLevel -= 1;
        $this->navigateToPrevOperator();
        $this->workFlowTypes[] = CommandClasses::None;

        return $this;
    }

    /**
     * Добавляет блок case в цепочку.
     *
     * @param  string  $caseStatement  regex-паттерн для сравнения с выводом switch
     */
    public function case(string $caseStatement): ChainSession
    {
        $this->globalCaseCounter += 1;
        $this->registerBlock(
            new CommandCase($caseStatement),
            $this->deepLevel.'.case.'.$this->globalCaseCounter
        );

        return $this;
    }

    public function endCase(): ChainSession
    {
        $lastBlock = $this->closeBlock();
        $this->operatorsGraph[$this->currOperator]->addToBody($this->blockGraph[$lastBlock]);
        $this->workFlowTypes[] = CommandClasses::None;

        return $this;
    }

    // ─── Функции ──────────────────────────────────────────────────────────────

    /**
     * Объявляет начало именованной функции.
     */
    public function declareFunction(string $name): ChainSession
    {
        $this->functions[$name] = [];

        return $this;
    }

    /**
     * Фиксирует текущую цепочку как тело функции.
     */
    public function endFunction(string $name): void
    {
        $this->functions[$name] = [
            'chain' => $this->chainCommands,
            'workflow' => $this->workFlowTypes,
        ];
    }

    /**
     * Выполняет ранее объявленную функцию.
     *
     * @throws WorkflowTypeOrderException
     */
    public function useFunction(string $name): ChainSession
    {
        if ($this->checkWorkFlow($this->functions[$name]['workflow'])) {
            foreach ($this->functions[$name]['chain'] as $command) {
                $command->execution($this->shell);
            }
        }

        return $this;
    }

    // ─── Выполнение и контекст ────────────────────────────────────────────────

    /**
     * Применяет всю цепочку команд.
     *
     * @throws WorkflowTypeOrderException
     */
    public function apply(): ChainSession
    {
        if ($this->checkWorkFlow($this->workFlowTypes)) {
            foreach ($this->chainCommands as $command) {
                $this->chainContext[] = $command->execution($this->shell);
            }
        }

        return $this;
    }

    /**
     * Возвращает плоский контекст выполнения всех exec команд.
     *
     * @param  array  $con     внутренний параметр рекурсии, не указывать при вызове
     * @param  array  $output  внутренний параметр рекурсии, не указывать при вызове
     * @return array{command: list<string>, exit_code: list<string>, output: list<string>}
     */
    public function getExecContext(array $con = [], array $output = ['command' => [], 'exit_code' => [], 'output' => []]): array
    {
        if ($con === []) {
            $con = $this->chainContext;
        }
        foreach ($con as $context) {
            if (array_key_exists('command', $con)) {
                $output['command'][] = $con['command'];
                $output['exit_code'][] = $con['exit_code'];
                $output['output'][] = $con['output'];

                return $output;
            } else {
                $output = $this->getExecContext($context, $output);
            }
        }

        return $output;
    }

    /**
     * Валидирует порядок команд в workflow согласно правилам.
     *
     * @internal
     * @throws WorkflowTypeOrderException
     */
    private function checkWorkFlow(array $workflow): bool
    {
        return (new WorkflowValidator(new WorkflowRules()))->validate($workflow);
    }
}
