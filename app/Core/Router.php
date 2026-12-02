<?php
/**
 * Router — part of the FRONT CONTROLLER pattern.
 *
 * All API requests come to one file (api/index.php). The router looks at the
 * method and the path and calls the right controller method:
 *
 *     $router->get('/adventures/{id}', [AdventureController::class, 'show']);
 *     GET /adventures/5   →   (new AdventureController())->show($request, 5)
 *
 * {id} matches only digits, so "/adventures/abc" is simply "not found".
 * The list of all routes is in app/routes.php.
 */

declare(strict_types=1);

final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: array}> */
    private array $routes = [];

    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, array $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function patch(string $pattern, array $handler): void
    {
        $this->add('PATCH', $pattern, $handler);
    }

    public function delete(string $pattern, array $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    /**
     * Finds the route of the request and runs its controller method.
     * Returns what the controller returned (it becomes the JSON answer).
     */
    public function dispatch(Request $request): mixed
    {
        $pathExistsForOtherMethod = false;

        foreach ($this->routes as $route) {
            $ids = $this->match($route['pattern'], $request->path);
            if ($ids === null) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $pathExistsForOtherMethod = true;
                continue;
            }

            [$controllerClass, $method] = $route['handler'];
            return (new $controllerClass())->$method($request, ...$ids);
        }

        if ($pathExistsForOtherMethod) {
            throw new HttpException(405, "This address doesn't accept {$request->method} requests");
        }
        throw HttpException::notFound('Unknown API address');
    }

    private function add(string $method, string $pattern, array $handler): void
    {
        $this->routes[] = ['method' => $method, 'pattern' => $pattern, 'handler' => $handler];
    }

    /** "/adventures/{id}" and "/adventures/5" → [5]; no match → null. */
    private function match(string $pattern, string $path): ?array
    {
        $regex = '#^' . preg_replace('#\{\w+\}#', '(\d+)', $pattern) . '$#';
        if (!preg_match($regex, $path, $matches)) {
            return null;
        }
        return array_map('intval', array_slice($matches, 1));
    }
}
