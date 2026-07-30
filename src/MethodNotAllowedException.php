<?php
declare(strict_types=1);
namespace Coroq\RequestHandler;

use RuntimeException;

/**
 * Thrown when a request handler does not support the request's HTTP method.
 *
 * Catch this at the edge of your middleware queue and turn it into
 * a 405 response with an Allow header, or a 204 for OPTIONS requests.
 */
class MethodNotAllowedException extends RuntimeException {
  /**
   * @param list<string> $allowedMethods HTTP methods the handler supports
   */
  public function __construct(
    public array $allowedMethods = [],
  ) {
    parent::__construct('Method not allowed');
  }
}
