<?php

declare(strict_types=1);

namespace TestCases;

use Lsr\Core\Requests\Dto\ErrorResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorResponseTest extends TestCase
{
    #[Test]
    public function the_trace_has_no_frame_arguments(): void {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            $exception = self::thrower(new SelfReferencing('secret'), ['password' => 'secret']);
        } finally {
            ini_set('zend.exception_ignore_args', $previous === false ? '1' : $previous);
        }
        self::assertArrayHasKey('args', $exception->getTrace()[0], 'The exception must carry arguments for this test.');

        $trace = (new ErrorResponse('Failed', exception: $exception))->jsonSerialize()['exception']['trace'];

        self::assertNotEmpty($trace);
        foreach ($trace as $frame) {
            self::assertArrayNotHasKey('args', $frame);
        }
        self::assertSame('thrower', $trace[0]['function']);
        self::assertSame(self::class, $trace[0]['class']);
        self::assertSame('::', $trace[0]['type']);
        self::assertSame(__FILE__, $trace[0]['file']);
        self::assertIsInt($trace[0]['line']);
        self::assertStringNotContainsString('secret', json_encode($trace, JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function the_message_and_code_are_kept(): void {
        $json = (new ErrorResponse('Failed', exception: new RuntimeException('Boom', 12)))->jsonSerialize();

        self::assertSame('Boom', $json['exception']['message']);
        self::assertSame(12, $json['exception']['code']);
    }

    /**
     * @param array<string,string> $context
     */
    private static function thrower(SelfReferencing $object, array $context): RuntimeException {
        return new RuntimeException('Boom');
    }
}

final class SelfReferencing
{
    public self $self;

    public function __construct(public string $value) {
        $this->self = $this;
    }
}
