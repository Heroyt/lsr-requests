<?php

declare(strict_types=1);

namespace Lsr\Core\Requests\Lifecycle;

interface RequestMappingLifecycleHookInterface
{
    public function record(RequestMappingEvent $event): void;
}
