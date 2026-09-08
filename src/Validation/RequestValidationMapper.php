<?php

declare(strict_types=1);

namespace Lsr\Core\Requests\Validation;

use Lsr\Core\Requests\Lifecycle\RequestMappingEvent;
use Lsr\Core\Requests\Lifecycle\RequestMappingLifecycleHookInterface;
use Lsr\Core\Requests\Request;
use Lsr\ObjectValidation\Exceptions\ValidationException;
use Lsr\ObjectValidation\Exceptions\ValidationMultiException;
use Lsr\ObjectValidation\Validator;
use Lsr\Serializer\Mapper;
use RuntimeException;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Throwable;

class RequestValidationMapper
{
    public private(set) Request $request;
    private ?RequestMappingLifecycleHookInterface $lifecycleHook = null;

    public function __construct(
        private readonly Mapper $denormalizer,
    ) {
    }

    public function setRequest(Request $request): RequestValidationMapper {
        $this->request = $request;
        return $this;
    }

    public function setLifecycleHook(RequestMappingLifecycleHookInterface $hook): static {
        $this->lifecycleHook = $hook;
        return $this;
    }


    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     * @throws ValidationException On validation
     * @throws ExceptionInterface On denormalization
     */
    public function mapBodyToObject(string $class): object {
        if ( ! isset($this->request)) {
            throw new RuntimeException('Request is not set - call setRequest() before mapping');
        }
        return $this->mapDataToObject(
            $this->request->getParsedBody(),
            $class,
            RequestMappingEvent::BODY,
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     * @throws ValidationException On validation
     * @throws ExceptionInterface On denormalization
     */
    public function mapQueryToObject(string $class): object {
        if ( ! isset($this->request)) {
            throw new RuntimeException('Request is not set - call setRequest() before mapping');
        }
        return $this->mapDataToObject(
            $this->request->getQueryParams(),
            $class,
            RequestMappingEvent::QUERY,
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     * @throws ValidationException On validation
     * @throws ExceptionInterface On denormalization
     */
    private function mapDataToObject(mixed $data, string $class, string $source): object {
        $startedAt = hrtime(true);
        $outcome = RequestMappingEvent::ERROR;
        $validationErrorCount = 0;
        $errorType = null;

        try {
            /** @var T $object */
            $object = $this->denormalizer->map(
                $data,
                $class,
                [
                    'disable_type_enforcement' => true,
                ],
            );

            $exceptions = [];

            try {
                new Validator()->validateAll($object);
            } catch (ValidationException $e) {
                $exceptions[] = $e;
            }

            try {
                if (method_exists($object, 'validate')) {
                    $object->validate();
                }
            } catch (ValidationException $e) {
                $exceptions[] = $e;
            }

            $validationErrorCount = count($exceptions);
            if ($validationErrorCount === 1) {
                $outcome = RequestMappingEvent::INVALID;
                assert(isset($exceptions[0]));
                throw $exceptions[0];
            }

            if ($validationErrorCount > 1) {
                $outcome = RequestMappingEvent::INVALID;
                throw new ValidationMultiException($exceptions);
            }

            $outcome = RequestMappingEvent::SUCCESS;
            return $object;
        } catch (Throwable $exception) {
            $errorType = $exception::class;
            throw $exception;
        } finally {
            $this->recordLifecycle(
                new RequestMappingEvent(
                    $source,
                    $class,
                    $outcome,
                    (hrtime(true) - $startedAt) / 1_000_000_000,
                    $validationErrorCount,
                    $errorType,
                ),
            );
        }
    }

    private function recordLifecycle(RequestMappingEvent $event): void {
        try {
            $this->lifecycleHook?->record($event);
        } catch (Throwable) {
            // Lifecycle hooks must never affect request mapping.
        }
    }
}
