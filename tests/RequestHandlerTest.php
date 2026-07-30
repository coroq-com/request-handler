<?php
declare(strict_types=1);
namespace Coroq\RequestHandler\Test;

use Coroq\RequestHandler\RequestHandler;
use Coroq\RequestHandler\MethodNotAllowedException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RequestHandlerTest extends TestCase {
  private Psr17Factory $factory;

  protected function setUp(): void {
    $this->factory = new Psr17Factory();
  }

  private function makeGetHandler(): RequestHandler {
    return new class($this->factory) extends RequestHandler {
      public function __construct(private Psr17Factory $factory) {}
      public function handleGet(): ResponseInterface {
        $response = $this->factory->createResponse(200);
        $response->getBody()->write('get response');
        return $response;
      }
    };
  }

  private function makePostHandler(?\stdClass $seen = null): RequestHandler {
    $seen ??= new \stdClass();
    return new class($this->factory, $seen) extends RequestHandler {
      public function __construct(private Psr17Factory $factory, private \stdClass $seen) {}
      public function handlePost(): ResponseInterface {
        $this->seen->post = $this->post;
        $this->seen->get = $this->get;
        $this->seen->cookie = $this->cookie;
        $this->seen->attributes = $this->attributes;
        return $this->factory->createResponse(200);
      }
    };
  }

  public function testGetIsDispatchedToHandleGet(): void {
    $response = $this->makeGetHandler()->handle($this->factory->createServerRequest('GET', '/'));
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame('get response', (string)$response->getBody());
  }

  public function testRequestIsLoadedIntoProperties(): void {
    $request = $this->factory->createServerRequest('POST', '/x?a=1')
      ->withQueryParams(['a' => '1'])
      ->withParsedBody(['b' => '2'])
      ->withCookieParams(['c' => '3'])
      ->withAttribute('d', '4');
    $seen = new \stdClass();
    $this->makePostHandler($seen)->handle($request);
    $this->assertSame(['a' => '1'], $seen->get);
    $this->assertSame(['b' => '2'], $seen->post);
    $this->assertSame(['c' => '3'], $seen->cookie);
    $this->assertSame(['d' => '4'], $seen->attributes);
  }

  public function testNullParsedBodyBecomesEmptyArray(): void {
    $seen = new \stdClass();
    $this->makePostHandler($seen)->handle($this->factory->createServerRequest('POST', '/'));
    $this->assertSame([], $seen->post);
  }

  public function testObjectParsedBodyBecomesEmptyArray(): void {
    $seen = new \stdClass();
    $request = $this->factory->createServerRequest('POST', '/')->withParsedBody((object)['b' => '2']);
    $this->makePostHandler($seen)->handle($request);
    $this->assertSame([], $seen->post);
  }

  public function testUnsupportedMethodThrowsMethodNotAllowed(): void {
    $this->expectException(MethodNotAllowedException::class);
    $this->makePostHandler()->handle($this->factory->createServerRequest('GET', '/'));
  }

  public function testAllowedMethodsListsOverriddenHandlers(): void {
    try {
      $this->makePostHandler()->handle($this->factory->createServerRequest('GET', '/'));
      $this->fail('MethodNotAllowedException was not thrown');
    }
    catch (MethodNotAllowedException $exception) {
      $this->assertSame(['POST'], $exception->allowedMethods);
    }
  }

  public function testSupportingGetImpliesSupportingHead(): void {
    try {
      $this->makeGetHandler()->handle($this->factory->createServerRequest('DELETE', '/'));
      $this->fail('MethodNotAllowedException was not thrown');
    }
    catch (MethodNotAllowedException $exception) {
      $this->assertSame(['GET', 'HEAD'], $exception->allowedMethods);
    }
  }

  public function testHeadFallsBackToHandleGet(): void {
    $response = $this->makeGetHandler()->handle($this->factory->createServerRequest('HEAD', '/'));
    $this->assertSame(200, $response->getStatusCode());
  }

  public function testHeadWithoutGetThrowsMethodNotAllowed(): void {
    $this->expectException(MethodNotAllowedException::class);
    $this->makePostHandler()->handle($this->factory->createServerRequest('HEAD', '/'));
  }

  public function testOptionsThrowsMethodNotAllowedWithAllowedMethods(): void {
    try {
      $this->makeGetHandler()->handle($this->factory->createServerRequest('OPTIONS', '/'));
      $this->fail('MethodNotAllowedException was not thrown');
    }
    catch (MethodNotAllowedException $exception) {
      $this->assertSame(['GET', 'HEAD'], $exception->allowedMethods);
    }
  }

  public function testQueryIsDispatchedToHandleQuery(): void {
    $controller = new class($this->factory) extends RequestHandler {
      public function __construct(private Psr17Factory $factory) {}
      public function handleQuery(): ResponseInterface {
        return $this->factory->createResponse(200);
      }
    };
    $response = $controller->handle($this->factory->createServerRequest('QUERY', '/'));
    $this->assertSame(200, $response->getStatusCode());
  }

  public function testUnknownMethodIsDispatchedToHandleOthers(): void {
    $this->expectException(MethodNotAllowedException::class);
    $this->makeGetHandler()->handle($this->factory->createServerRequest('TRACE', '/'));
  }

  public function testHandleOverrideMakesMethodAgnosticHandler(): void {
    $controller = new class($this->factory) extends RequestHandler {
      public function __construct(private Psr17Factory $factory) {}
      public function handle(ServerRequestInterface $request): ResponseInterface {
        return $this->factory->createResponse(404);
      }
    };
    $this->assertSame(404, $controller->handle($this->factory->createServerRequest('GET', '/'))->getStatusCode());
    $this->assertSame(404, $controller->handle($this->factory->createServerRequest('POST', '/'))->getStatusCode());
  }

  public function testHandleOverrideCanDecorateDispatchViaParentCall(): void {
    $controller = new class($this->factory) extends RequestHandler {
      public function __construct(private Psr17Factory $factory) {}
      public function handle(ServerRequestInterface $request): ResponseInterface {
        try {
          return parent::handle($request);
        }
        catch (MethodNotAllowedException) {
          return $this->factory->createResponse(405);
        }
      }
      public function handleGet(): ResponseInterface {
        return $this->factory->createResponse(200);
      }
    };
    $this->assertSame(200, $controller->handle($this->factory->createServerRequest('GET', '/'))->getStatusCode());
    $this->assertSame(405, $controller->handle($this->factory->createServerRequest('DELETE', '/'))->getStatusCode());
  }

  public function testIsAPsr15RequestHandler(): void {
    $this->assertInstanceOf(RequestHandlerInterface::class, $this->makeGetHandler());
  }
}
