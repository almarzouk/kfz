<?php

namespace Tests\Support\Observability;

use Sentry\Event;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;

final class CapturingSentryTransport implements TransportInterface
{
    /** @var list<Event> */
    public array $events = [];

    public bool $throwOnSend = false;

    public function send(Event $event): Result
    {
        if ($this->throwOnSend) {
            throw new \RuntimeException('forced sentry transport failure');
        }

        $this->events[] = $event;

        return new Result(ResultStatus::success(), $event);
    }

    public function close(?int $timeout = null): Result
    {
        return new Result(ResultStatus::success());
    }

    /** @return list<Event> */
    public function exceptionEvents(): array
    {
        return array_values(array_filter(
            $this->events,
            fn (Event $event): bool => $event->getExceptions() !== [],
        ));
    }
}
