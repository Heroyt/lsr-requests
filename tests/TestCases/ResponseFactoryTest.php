<?php

declare(strict_types=1);

namespace TestCases;

use Lsr\Core\Requests\ResponseFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Serializer;

final class ResponseFactoryTest extends TestCase
{
    public function test_json_response_preserves_options_and_overrides_content_type(): void {
        $factory = new ResponseFactory(new Serializer([], [new JsonEncoder()]), new Psr17Factory());
        $response = $factory->createJsonResponse(
            ['message' => 'Žluťoučký kůň', 'count' => 2],
            202,
            ['Content-Type' => 'text/plain', 'Set-Cookie' => ['first=1', 'second=2']],
            '2',
            'Queued',
        );

        self::assertSame(['message' => 'Žluťoučký kůň', 'count' => 2], json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR));
        self::assertSame(202, $response->getStatusCode());
        self::assertSame('Queued', $response->getReasonPhrase());
        self::assertSame('2', $response->getProtocolVersion());
        self::assertSame(['first=1', 'second=2'], $response->getHeader('Set-Cookie'));
        self::assertSame(['application/json'], $response->getHeader('Content-Type'));
    }
}
