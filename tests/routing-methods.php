<?php

declare(strict_types=1);

require ($argv[1] ?? dirname(__DIR__) . '/vendor/autoload.php');

use Nyholm\Psr7\ServerRequest;
use Strux\Component\Exceptions\Http\HttpMethodNotAllowedException;
use Strux\Component\Routing\Router;
use Strux\Foundation\Application;
use Strux\Foundation\Container;

function checkRoute(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$router = new Router(new ServerRequest('GET', '/'));
$container = new Container();
$container->singleton(Router::class, $router);
$app = new Application($container);
$handler = static fn() => 'ok';

$app->any('/all', $handler)->name('all')->middleware(['example']);
$app->match(['get', 'POST', 'get'], '/selected', $handler)->name('selected')->middleware(['selected-middleware']);
$app->group(['prefix' => '/group'], static fn(Application $app) => $app->match(['PATCH'], '/item', $handler));

foreach (Router::HTTP_METHODS as $method) {
    $route = $router->dispatch($method, '/all');
    checkRoute($route['name'] === 'all' && $route['middleware'] === ['example'], "any failed for $method");
}
foreach (['GET', 'POST'] as $method) {
    $route = $router->dispatch($method, '/selected');
    checkRoute($route['name'] === 'selected' && $route['middleware'] === ['selected-middleware'], "match failed for $method");
}
try {
    $router->dispatch('DELETE', '/selected');
    throw new RuntimeException('An unregistered method was accepted.');
} catch (HttpMethodNotAllowedException $exception) {
    checkRoute($exception->getAllowedMethods() === ['GET', 'POST'], 'Incorrect allowed methods.');
}
checkRoute($router->dispatch('PATCH', '/group/item')['type'] === 'handler', 'Group prefix failed.');

foreach ([[], ['GET', 'TRACE'], ['GET', 123]] as $methods) {
    try {
        $app->match($methods, '/invalid', $handler);
        throw new RuntimeException('Invalid methods were accepted.');
    } catch (InvalidArgumentException) {
    }
}
try {
    $router->dispatch('GET', '/invalid');
    throw new RuntimeException('Invalid registration left a partial route.');
} catch (Strux\Component\Exceptions\RouteNotFoundException) {
}
echo "Routing method tests passed.\n";
