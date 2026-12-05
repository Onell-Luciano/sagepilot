<?php

declare(strict_types=1);

namespace SagePilot\Core;

final class Request
{
    /** @var array<string, string> paramètres extraits de l'URL par le routeur */
    private array $attributs = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $serveur
     */
    public function __construct(
        public readonly string $methode,
        public readonly string $chemin,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $serveur = [],
    ) {
    }

    public static function depuisGlobales(): self
    {
        $chemin = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            '/' . trim(is_string($chemin) ? rawurldecode($chemin) : '/', '/'),
            $_GET,
            $_POST,
            $_SERVER,
        );
    }

    public function estPost(): bool
    {
        return $this->methode === 'POST';
    }

    public function query(string $cle, ?string $defaut = null): ?string
    {
        $v = $this->query[$cle] ?? null;

        return is_string($v) && trim($v) !== '' ? trim($v) : $defaut;
    }

    public function post(string $cle, ?string $defaut = null): ?string
    {
        $v = $this->post[$cle] ?? null;

        return is_string($v) ? trim($v) : $defaut;
    }

    public function queryInt(string $cle): ?int
    {
        $v = filter_var($this->query($cle), FILTER_VALIDATE_INT);

        return $v === false ? null : $v;
    }

    /** @return array<string, mixed> */
    public function toutesQuery(): array
    {
        return $this->query;
    }

    public function ip(): string
    {
        return (string) ($this->serveur['REMOTE_ADDR'] ?? 'cli');
    }

    /** @param array<string, string> $attributs */
    public function avecAttributs(array $attributs): self
    {
        $copie = clone $this;
        $copie->attributs = $attributs;

        return $copie;
    }

    public function attribut(string $cle): string
    {
        return $this->attributs[$cle] ?? '';
    }
}
