<?php

declare(strict_types=1);

namespace TestCases;

use Lsr\Core\Requests\Lifecycle\RequestMappingEvent;
use Lsr\Core\Requests\Lifecycle\RequestMappingLifecycleHookInterface;

final class RecordingRequestMappingHook implements RequestMappingLifecycleHookInterface
{
    /** @var list<RequestMappingEvent> */
    public array $events = [];

    public function record(RequestMappingEvent $event): void
    {
        $this->events[] = $event;
    }
}
