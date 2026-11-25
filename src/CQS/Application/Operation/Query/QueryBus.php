<?php

declare(strict_types=1);

namespace BoutDeCode\ETLCoreBundle\CQS\Application\Operation\Query;

interface QueryBus
{
    /**
     * @param array<object> $stamps transport-specific metadata, interpreted by the bus implementation
     */
    public function ask(Query $query, array $stamps = []): mixed;
}
