<?php
declare(strict_types=1);
namespace Coroq\RequestHandler;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionMethod;

/**
 * Request handler base that dispatches by HTTP method.
 *
 * handle() loads the request into properties and dispatches to
 * handleGet()/handlePost() etc. Methods the subclass does not override
 * throw MethodNotAllowedException; response building is left to the
 * edge of the middleware queue.
 *
 * For method-agnostic handlers, or to decorate the dispatch itself,
 * override handle() (call parent::handle() when you need the dispatch).
 *
 * Request handlers hold the request, so use one instance per request;
 * do not share instances via a caching container.
 */
abstract class RequestHandler implements RequestHandlerInterface {
  use RequestLoadingTrait;

  public function handle(ServerRequestInterface $request): ResponseInterface {
    $this->loadRequest($request);
    return match ($request->getMethod()) {
      'GET' => $this->handleGet(),
      'POST' => $this->handlePost(),
      'PUT' => $this->handlePut(),
      'DELETE' => $this->handleDelete(),
      'PATCH' => $this->handlePatch(),
      'QUERY' => $this->handleQuery(),
      'HEAD' => $this->handleHead(),
      'OPTIONS' => $this->handleOptions(),
      default => $this->handleOthers(),
    };
  }

  public function handleGet(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  public function handlePost(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  public function handlePut(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  public function handleDelete(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  public function handlePatch(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  public function handleQuery(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  /**
   * HEAD falls back to handleGet(). A HEAD response is defined as
   * the GET response without the body; stripping the body is the
   * emitter's or the web server's job.
   */
  public function handleHead(): ResponseInterface {
    return $this->handleGet();
  }

  /**
   * OPTIONS throws MethodNotAllowedException by default so that the
   * edge of the queue can answer with 204 + Allow using allowedMethods.
   */
  public function handleOptions(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  public function handleOthers(): ResponseInterface {
    throw new MethodNotAllowedException($this->getAllowedMethods());
  }

  /**
   * HTTP methods this handler supports, detected by checking
   * which handleXxx() methods the subclass overrides.
   *
   * @return list<string>
   */
  protected function getAllowedMethods(): array {
    $handlers = [
      'GET' => 'handleGet',
      'HEAD' => 'handleHead',
      'POST' => 'handlePost',
      'PUT' => 'handlePut',
      'DELETE' => 'handleDelete',
      'PATCH' => 'handlePatch',
      'QUERY' => 'handleQuery',
      'OPTIONS' => 'handleOptions',
    ];
    $allowed = [];
    foreach ($handlers as $method => $handler) {
      $declaringClass = (new ReflectionMethod($this, $handler))->getDeclaringClass()->getName();
      if ($declaringClass !== self::class) {
        $allowed[] = $method;
      }
    }
    // handleHead() delegates to handleGet() by default,
    // so supporting GET implies supporting HEAD.
    if (in_array('GET', $allowed, true) && !in_array('HEAD', $allowed, true)) {
      array_splice($allowed, 1, 0, ['HEAD']);
    }
    return $allowed;
  }
}
