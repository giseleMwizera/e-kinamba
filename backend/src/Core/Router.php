<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router. Routes are registered with a method + path pattern.
 * Path params use {name} syntax and are passed to the handler as an
 * associative array.
 */
final class Router
{
    /** @var array<int, array{method:string, regex:string, params:array, handler:callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $params = [];
        $regex = preg_replace_callback('/\{(\w+)\}/', function ($m) use (&$params) {
            $params[] = $m[1];
            return '([^/]+)';
        }, $pattern);

        $this->routes[] = [
            'method'  => strtoupper($method),
            'regex'   => '#^' . $regex . '$#',
            'params'  => $params,
            'handler' => $handler,
        ];
    }

    public function get(string $p, callable $h): void    { $this->add('GET', $p, $h); }
    public function post(string $p, callable $h): void   { $this->add('POST', $p, $h); }
    public function patch(string $p, callable $h): void  { $this->add('PATCH', $p, $h); }
    public function put(string $p, callable $h): void    { $this->add('PUT', $p, $h); }
    public function delete(string $p, callable $h): void { $this->add('DELETE', $p, $h); }

    public function dispatch(Request $request): void
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            $pathMatched = true;

            if ($route['method'] !== $request->method) {
                continue;
            }

            array_shift($matches);
            $args = array_combine($route['params'], $matches) ?: [];
            ($route['handler'])($request, $args);
            return;
        }

        if ($pathMatched) {
            Response::error('Method not allowed', 405);
        }
        Response::error('Not found: ' . $request->path, 404);
    }
}
