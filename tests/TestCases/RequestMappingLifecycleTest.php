<?php

declare(strict_types=1);

namespace TestCases;

use Lsr\Core\Requests\Lifecycle\RequestMappingEvent;
use Lsr\Core\Requests\Request;
use Lsr\Core\Requests\Validation\RequestValidationMapper;
use Lsr\ObjectValidation\Exceptions\ValidationException;
use Lsr\Serializer\Mapper;
use Lsr\Serializer\Normalizer\DateTimeNormalizer;
use Lsr\Serializer\Normalizer\DibiRowNormalizer;
use Mocks\MockRequestObj;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;
use Symfony\Component\Serializer\Normalizer\JsonSerializableNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

final class RequestMappingLifecycleTest extends TestCase
{
    public function test_reports_successful_body_mapping_without_payload(): void {
        $hook = new RecordingRequestMappingHook();
        $mapper = $this->mapper($hook, ['name' => 'Jane Doe', 'age' => 28, 'tags' => []]);

        $mapper->mapBodyToObject(MockRequestObj::class);

        self::assertCount(1, $hook->events);
        self::assertSame(RequestMappingEvent::BODY, $hook->events[0]->source);
        self::assertSame(MockRequestObj::class, $hook->events[0]->targetClass);
        self::assertSame(RequestMappingEvent::SUCCESS, $hook->events[0]->outcome);
        self::assertSame(0, $hook->events[0]->validationErrorCount);
    }

    public function test_reports_validation_failure_without_payload_fields(): void {
        $hook = new RecordingRequestMappingHook();
        $mapper = $this->mapper($hook, ['name' => '', 'age' => 28, 'tags' => []]);

        try {
            $mapper->mapBodyToObject(MockRequestObj::class);
            self::fail('Expected request validation to fail.');
        } catch (ValidationException) {
            self::assertCount(1, $hook->events);
            self::assertSame(RequestMappingEvent::INVALID, $hook->events[0]->outcome);
            self::assertGreaterThan(0, $hook->events[0]->validationErrorCount);
        }
    }

    public function test_mapping_without_lifecycle_hook_remains_supported(): void {
        $mapper = $this->mapper(null, ['name' => 'Jane Doe', 'age' => 28, 'tags' => []]);

        $object = $mapper->mapBodyToObject(MockRequestObj::class);

        self::assertInstanceOf(MockRequestObj::class, $object);
        self::assertSame('Jane Doe', $object->name);
    }

    /** @param array<string, mixed> $body */
    private function mapper(?RecordingRequestMappingHook $hook, array $body): RequestValidationMapper {
        $request = new Request(
            (new ServerRequest('POST', '/'))->withParsedBody($body),
        );
        $mapper = new RequestValidationMapper(
            new Mapper(
                new Serializer([
                    new ArrayDenormalizer(),
                    new DateTimeNormalizer(),
                    new DibiRowNormalizer(),
                    new BackedEnumNormalizer(),
                    new JsonSerializableNormalizer(),
                    new ObjectNormalizer(propertyTypeExtractor: new ReflectionExtractor()),
                ]),
            ),
        );
        if ($hook !== null) {
            $mapper->setLifecycleHook($hook);
        }
        return $mapper->setRequest($request);
    }
}
