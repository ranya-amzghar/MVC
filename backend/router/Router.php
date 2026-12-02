<?php

/**
 * Routeur HTTP léger permettant de déclarer des routes et de dispatcher
 * chaque requête vers le contrôleur et la méthode correspondants.
 */
class Router
{
    /**
     * Liste des routes enregistrées.
     *
     * @var array<int, array{method: string, path: string, pattern: string, handler: array|string|callable}>
     */
    private array $routes = [];

    /**
     * Enregistre une route pour une méthode HTTP donnée.
     */
    public function addRoute(string $method, string $path, array|string|callable $handler): self
    {
        $normalizedPath = $this->normalizePath($path);

        $this->routes[] = [
            'method'  => strtoupper(trim($method)),
            'path'    => $normalizedPath,
            'pattern' => $this->compilePattern($normalizedPath),
            'handler' => $handler,
        ];

        return $this;
    }

    /**
     * Déclare une route GET.
     */
    public function get(string $path, array|string|callable $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * Déclare une route POST.
     */
    public function post(string $path, array|string|callable $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Déclare une route PUT.
     */
    public function put(string $path, array|string|callable $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Déclare une route PATCH.
     */
    public function patch(string $path, array|string|callable $handler): self
    {
        return $this->addRoute('PATCH', $path, $handler);
    }

    /**
     * Déclare une route DELETE.
     */
    public function delete(string $path, array|string|callable $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Retourne toutes les routes déclarées.
     *
     * @return array<int, array{method: string, path: string, pattern: string, handler: array|string|callable}>
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Analyse la requête courante (ou celle passée en paramètre) et exécute
     * le contrôleur et la méthode correspondants.
     */
    public function dispatch(?string $method = null, ?string $uri = null): mixed
    {
        $requestMethod = strtoupper(trim($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        $requestPath = $this->resolvePath($uri);

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $requestPath, $matches)) {
                continue;
            }

            $allowedMethods[] = $route['method'];

            if ($route['method'] !== $requestMethod) {
                continue;
            }

            $params = $this->extractParams($matches);
            return $this->invokeHandler($route['handler'], $params);
        }

        if ($allowedMethods !== []) {
            $uniqueAllowed = array_values(array_unique($allowedMethods));
            $this->sendJsonError(
                405,
                'Méthode non autorisée',
                ['Allow: ' . implode(', ', $uniqueAllowed)]
            );
            return null;
        }

        $this->sendJsonError(404, 'Route introuvable');
        return null;
    }

    /**
     * Normalise un chemin URI (commence par '/', sans '/' final sauf pour la racine).
     */
    private function normalizePath(string $path): string
    {
        $cleanPath = preg_replace('#/+#', '/', trim($path)) ?? '/';
        $cleanPath = '/' . trim($cleanPath, '/');

        return $cleanPath === '' ? '/' : $cleanPath;
    }

    /**
     * Transforme un chemin avec paramètres dynamiques (ex: /sections/{id}) en expression régulière.
     */
    private function compilePattern(string $normalizedPath): string
    {
        $segments = explode('/', $normalizedPath);
        $compiled = array_map(
            static function (string $segment): string {
                if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $match)) {
                    return '(?P<' . $match[1] . '>[^/]+)';
                }

                return preg_quote($segment, '#');
            },
            $segments
        );

        return '#^' . implode('/', $compiled) . '$#';
    }

    /**
     * Extrait les paramètres capturés dans l'ordre d'apparition.
     *
     * @return array<int, string>
     */
    private function extractParams(array $matches): array
    {
        $namedParams = array_filter(
            $matches,
            static fn(int|string $key): bool => is_string($key),
            ARRAY_FILTER_USE_KEY
        );

        return array_map('urldecode', array_values($namedParams));
    }

    /**
     * Résout le chemin de la requête en tenant compte de PATH_INFO, SCRIPT_NAME et ?route=.
     */
    private function resolvePath(?string $uri): string
    {
        if ($uri !== null) {
            $parsed = parse_url($uri, PHP_URL_PATH);
            return $this->normalizePath(is_string($parsed) ? $parsed : '/');
        }

        if (!empty($_SERVER['PATH_INFO'])) {
            return $this->normalizePath((string) $_SERVER['PATH_INFO']);
        }

        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($parsedPath) ? $parsedPath : '/';

        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName !== '' && str_starts_with($path, $scriptName)) {
            $path = substr($path, strlen($scriptName));
        } else {
            $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            if ($scriptDir !== '' && $scriptDir !== '.' && str_starts_with($path, $scriptDir)) {
                $path = substr($path, strlen($scriptDir));
            }
        }

        $normalized = $this->normalizePath($path);

        if ($normalized === '/' && isset($_GET['route']) && is_string($_GET['route']) && $_GET['route'] !== '') {
            return $this->normalizePath($_GET['route']);
        }

        return $normalized;
    }

    /**
     * Instancie le contrôleur si besoin et appelle la méthode cible avec les paramètres extraits.
     */
    private function invokeHandler(array|string|callable $handler, array $params): mixed
    {
        if (is_string($handler) && str_contains($handler, '@')) {
            $handler = explode('@', $handler, 2);
        }

        if (is_array($handler) && count($handler) === 2) {
            [$target, $action] = $handler;

            if (is_string($target)) {
                if (!class_exists($target)) {
                    throw new RuntimeException("Contrôleur introuvable : {$target}");
                }
                $controller = new $target();
            } elseif (is_object($target)) {
                $controller = $target;
            } else {
                throw new InvalidArgumentException('Cible de contrôleur invalide');
            }

            if (!is_string($action) || !method_exists($controller, $action)) {
                $className = $controller::class;
                throw new RuntimeException("Méthode introuvable : {$className}::{$action}");
            }

            return $controller->$action(...$params);
        }

        if (is_callable($handler)) {
            return $handler(...$params);
        }

        throw new InvalidArgumentException('Gestionnaire de route invalide');
    }

    /**
     * Envoie une réponse d'erreur JSON normalisée.
     *
     * @param array<int, string> $extraHeaders
     */
    private function sendJsonError(int $statusCode, string $message, array $extraHeaders = []): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            foreach ($extraHeaders as $header) {
                header($header);
            }
        }

        echo json_encode([
            'success' => false,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
    }
}
