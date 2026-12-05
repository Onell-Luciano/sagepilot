<?php

declare(strict_types=1);

namespace SagePilot\Core;

final class Route
{
    private readonly string $regex;

    /**
     * @param array{0: class-string, 1: string} $action
     * @param string|null $permission  permission RBAC exigée (null = page publique si $publique)
     */
    public function __construct(
        public readonly string $methode,
        public readonly string $motif,
        public readonly array $action,
        public readonly ?string $permission = null,
        public readonly bool $publique = false,
    ) {
        // /tickets/{id} → /tickets/(?P<id>[^/]+)
        $this->regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $motif) . '$#u';
    }

    /** @return array<string, string>|null paramètres si la route correspond */
    public function correspond(string $methode, string $chemin): ?array
    {
        if ($methode !== $this->methode || !preg_match($this->regex, $chemin, $m)) {
            return null;
        }

        return array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
    }
}
