<?php

declare(strict_types=1);

namespace SagePilot\Core;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @param array{0: class-string, 1: string} $action */
    public function get(string $motif, array $action, ?string $permission = null, bool $publique = false): self
    {
        $this->routes[] = new Route('GET', $motif, $action, $permission, $publique);

        return $this;
    }

    /** @param array{0: class-string, 1: string} $action */
    public function post(string $motif, array $action, ?string $permission = null, bool $publique = false): self
    {
        $this->routes[] = new Route('POST', $motif, $action, $permission, $publique);

        return $this;
    }

    /** @return array{0: Route, 1: array<string, string>} */
    public function trouver(string $methode, string $chemin): array
    {
        $methodeAutorisee = false;
        foreach ($this->routes as $route) {
            $params = $route->correspond($methode, $chemin);
            if ($params !== null) {
                return [$route, $params];
            }
            if ($route->correspond($methode === 'GET' ? 'POST' : 'GET', $chemin) !== null) {
                $methodeAutorisee = true;
            }
        }

        throw $methodeAutorisee ? new HttpException(405, 'Méthode non autorisée.') : HttpException::introuvable();
    }
}
