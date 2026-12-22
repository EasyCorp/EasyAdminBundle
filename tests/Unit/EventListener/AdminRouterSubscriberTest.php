<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\EventListener;

use EasyCorp\Bundle\EasyAdminBundle\EventListener\AdminRouterSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class AdminRouterSubscriberTest extends TestCase
{
    private AdminRouterSubscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriber = (new \ReflectionClass(AdminRouterSubscriber::class))->newInstanceWithoutConstructor();
    }

    #[DoesNotPerformAssertions]
    #[DataProvider('controllerDataProvider')]
    public function testFetchingControllerFromRequestAttributes(string|array|object $controller): void
    {
        $request = Request::create('/');
        $request->attributes->set('_controller', $controller);

        $this->subscriber->onKernelRequest(
            new RequestEvent(
                $this->createStub(HttpKernelInterface::class),
                $request,
                HttpKernelInterface::MAIN_REQUEST
            )
        );
    }

    public static function controllerDataProvider(): iterable
    {
        yield ['Some\\Class::method'];
        yield ['Some\\Class'];
        yield [['Some\\Class', 'method']];
        yield [new class {
            public function __invoke(): void
            {
            }
        }];
    }
}
