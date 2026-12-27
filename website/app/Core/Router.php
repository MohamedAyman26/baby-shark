<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: callable}> */
    private array $routes = [];
    /** @var callable|null */
    private $notFoundHandler = null;

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable $handler): void
    {
        $normalized = self::normalizePattern($pattern);
        $regex = self::compilePattern($normalized);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
        ];
    }

    public function setNotFound(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $lookupMethod = $method === 'HEAD' ? 'GET' : $method;
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $lookupMethod) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            /** @var Response $response */
            $response = ($route['handler'])($request, $params);
            return $response;
        }

        if ($this->notFoundHandler !== null) {
            /** @var Response $response */
            $response = ($this->notFoundHandler)($request);
            return $response;
        }

        return Response::text('404 Not Found', 404);
    }

    private static function normalizePattern(string $pattern): string
    {
        $trimmed = trim($pattern);
        if ($trimmed === '' || $trimmed === '/') {
            return '/';
        }

        return '/' . trim($trimmed, '/');
    }

    private static function compilePattern(string $normalizedPattern): string
    {
        if ($normalizedPattern === '/') {
            return '#^/$#';
        }

        $parts = explode('/', ltrim($normalizedPattern, '/'));
        $regexParts = [];

        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $m) === 1) {
                $regexParts[] = '(?P<' . $m[1] . '>[^/]+)';
            } else {
                $regexParts[] = preg_quote($part, '#');
            }
        }

        return '#^/' . implode('/', $regexParts) . '/?$#';
    }
}
