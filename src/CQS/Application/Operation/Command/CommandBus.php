<?php

declare(strict_types=1);

namespace BoutDeCode\ETLCoreBundle\CQS\Application\Operation\Command;

interface CommandBus
{
    /**
     * @param array<object> $stamps transport-specific metadata, interpreted by the bus implementation
     */
    public function dispatch(Command $command, array $stamps = []): mixed;
}
