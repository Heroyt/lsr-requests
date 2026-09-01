<?php

declare(strict_types=1);

namespace Lsr\Core\Requests\Lifecycle;

final readonly class RequestMappingEvent
{
    public const string BODY = 'body';
    public const string QUERY = 'query';

    public const string SUCCESS = 'success';
    public const string INVALID = 'invalid';
    public const string ERROR = 'error';

    /**
     * @param class-string $targetClass
     */
    public function __construct(
        public string $source,
        public string $targetClass,
        public string $outcome,
        public float $durationSeconds,
        public int $validationErrorCount = 0,
        public ?string $errorType = null,
    ) {
    }
}
