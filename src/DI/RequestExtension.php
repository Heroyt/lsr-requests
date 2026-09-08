<?php

declare(strict_types=1);

namespace Lsr\Core\Requests\DI;

use Lsr\Core\Requests\RequestFactory;
use Lsr\Core\Requests\ResponseFactory;
use Lsr\Core\Requests\StreamFactory;
use Nette;
use Nette\DI\CompilerExtension;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * @property object{
 *     responseFactory:class-string<ResponseFactoryInterface>,
 *     requestFactory:class-string<RequestFactoryInterface>,
 *     streamFactory:class-string<StreamFactoryInterface>,
 *         } $config
 */
class RequestExtension extends CompilerExtension
{
    public function getConfigSchema(): Nette\Schema\Schema {
        return Nette\Schema\Expect::structure(
            [
                'requestFactory' => Nette\Schema\Expect::string(
                    RequestFactory::class,
                )->assert(
                    static fn (mixed $value): bool => is_string($value) && class_exists($value) && is_a($value, RequestFactoryInterface::class, true),
                    'Request factory must be a valid class that implements ' . RequestFactoryInterface::class,
                ),
                'responseFactory' => Nette\Schema\Expect::string(
                    ResponseFactory::class,
                )->assert(
                    static fn (mixed $value): bool => is_string($value) && class_exists($value) && is_a($value, ResponseFactoryInterface::class, true),
                    'Response factory must be a valid class that implements ' . ResponseFactoryInterface::class,
                ),
                'streamFactory' => Nette\Schema\Expect::string(
                    StreamFactory::class,
                )->assert(
                    static fn (mixed $value): bool => is_string($value) && class_exists($value) && is_a($value, StreamFactoryInterface::class, true),
                    'Response factory must be a valid class that implements ' . StreamFactoryInterface::class,
                ),
            ],
        );
    }

    public function loadConfiguration(): void {
        $builder = $this->getContainerBuilder();

        $streamFactory = $builder->addDefinition($this->prefix('streamFactory'))
            ->setFactory($this->config->streamFactory)
            ->setAutowired()
            ->setTags(['lsr' => true, 'request' => true]);

        $requestFactory = $builder->addDefinition($this->prefix('requestFactory'))
            ->setFactory($this->config->requestFactory)
            ->setAutowired()
            ->setTags(['lsr' => true, 'request' => true]);

        $responseFactory = $builder->addDefinition($this->prefix('responseFactory'))
            ->setFactory($this->config->responseFactory)
            ->setArgument('streamFactory', $streamFactory)
            ->setAutowired()
            ->setTags(['lsr' => true, 'request' => true]);

        $this->initialization->addBody(
            '\Lsr\Exceptions\DispatchBreakException::setResponseFactory($this->getService(?));',
            [
                $responseFactory->getName(),
            ],
        );
    }

}
