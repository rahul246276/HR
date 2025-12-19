<?php
declare(strict_types=1);

namespace Lib;

class Router
{
    private array $routes = [];

    public function register(string $method, string $path, callable $handler): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
        ];
    }

    public function dispatch(array $request): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request['method']) {
                continue;
            }
            $match = $this->match($route['path'], $request['path']);
            if ($match !== false) {
                $request['params'] = $match;
                try {
                    ($route['handler'])($request);
                } catch (\Exception $e) {
                    json_response([
                        'error' => 'Handler error',
                        'message' => $e->getMessage(),
                        'path' => $request['path'],
                        'file' => $e->getFile(),
                        'line' => $e->getLine()
                    ], 500);
                }
                return;
            }
        }
        json_response([
            'error' => 'Not found',
            'path' => $request['path'],
            'method' => $request['method']
        ], 404);
    }

    private function match(string $pattern, string $path)
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        if (preg_match($regex, $path, $matches)) {
            return array_filter(
                $matches,
                fn($k) => !is_int($k),
                ARRAY_FILTER_USE_KEY
            );
        }
        return false;
    }
}

