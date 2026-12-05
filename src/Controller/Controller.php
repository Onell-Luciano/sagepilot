<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Domain\Periode;
use SagePilot\Domain\Utilisateur;

abstract class Controller
{
    public function __construct(protected readonly Contexte $ctx)
    {
    }

    protected function utilisateur(): Utilisateur
    {
        return $this->ctx->auth->utilisateur() ?? throw new HttpException(401, 'Authentification requise.');
    }

    protected function exiger(string $permission): void
    {
        if (!$this->ctx->rbac->peut($this->utilisateur(), $permission)) {
            throw HttpException::interdit();
        }
    }

    protected function peut(string $permission): bool
    {
        return $this->ctx->rbac->peut($this->ctx->auth->utilisateur(), $permission);
    }

    /** Dépôt de travail : celui du magasinier, sinon celui demandé (ou tous). */
    protected function depot(Request $r): ?int
    {
        return $this->ctx->rbac->depotAutorise($this->utilisateur(), $r->queryInt('depot'));
    }

    protected function periode(Request $r): Periode
    {
        return Periode::depuisSaisie($r->query('debut'), $r->query('fin'));
    }

    /** @param array<string, mixed> $donnees */
    protected function page(string $gabarit, string $titre, array $donnees = []): Response
    {
        return Response::html($this->ctx->vue->rendre($gabarit, ['titre' => $titre] + $donnees));
    }

    protected function rediriger(string $url, ?string $type = null, ?string $message = null): Response
    {
        if ($type !== null && $message !== null) {
            $this->ctx->session->flash($type, $message);
        }

        return Response::redirection($url);
    }

    /**
     * Message lisible d'une erreur SQL : les erreurs métier levées par THROW
     * (numéros 50000 et plus) sont montrées telles quelles, les autres masquées.
     */
    protected function messageSql(\PDOException $e): string
    {
        $info = $e->errorInfo ?? [];
        $numero = (int) ($info[1] ?? 0);
        if ($numero >= 50000) {
            return trim((string) preg_replace('/^(\[[^\]]+\])+/', '', (string) ($info[2] ?? $e->getMessage())));
        }
        error_log((string) $e);

        return 'Opération impossible (erreur base de données). L\'incident a été journalisé.';
    }
}
