<?php
declare(strict_types=1);
namespace Coroq\RequestHandler;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Loads the contents of a server request into working properties.
 *
 * Used by RequestHandler; can also be used standalone in a custom base
 * class: call loadRequest() at the start of your handle() method.
 */
trait RequestLoadingTrait {
  protected ServerRequestInterface $request;

  /** @var array<string,mixed> query parameters (like $_GET) */
  protected array $get = [];

  /** @var array<string,mixed> body parameters (like $_POST) */
  protected array $post = [];

  /** @var array<string,mixed> cookies (like $_COOKIE) */
  protected array $cookie = [];

  /** @var array<string,mixed> request attributes (path parameters etc.) */
  protected array $attributes = [];

  private function loadRequest(ServerRequestInterface $request): void {
    $this->request = $request;
    $this->get = $request->getQueryParams();
    $parsedBody = $request->getParsedBody();
    $this->post = is_array($parsedBody) ? $parsedBody : [];
    $this->cookie = $request->getCookieParams();
    $this->attributes = $request->getAttributes();
  }
}
