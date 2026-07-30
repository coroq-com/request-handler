<?php
declare(strict_types=1);
namespace Coroq\RequestHandler\Test;

use Coroq\RequestHandler\RequestLoadingTrait;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

class RequestLoadingTraitTest extends TestCase {
  public function testStandaloneUseInCustomClass(): void {
    $base = new class {
      use RequestLoadingTrait;
      public function take(ServerRequestInterface $request): void {
        $this->loadRequest($request);
      }
      public function dump(): array {
        return [$this->request, $this->get, $this->post, $this->cookie, $this->attributes];
      }
    };

    $request = (new Psr17Factory())->createServerRequest('POST', '/x')
      ->withQueryParams(['q' => '1'])
      ->withParsedBody(['p' => '2'])
      ->withCookieParams(['c' => '3'])
      ->withAttribute('a', '4');
    $base->take($request);

    [$loadedRequest, $get, $post, $cookie, $attributes] = $base->dump();
    $this->assertSame($request, $loadedRequest);
    $this->assertSame(['q' => '1'], $get);
    $this->assertSame(['p' => '2'], $post);
    $this->assertSame(['c' => '3'], $cookie);
    $this->assertSame(['a' => '4'], $attributes);
  }
}
