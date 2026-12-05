<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Domain\Article;
use SagePilot\Repository\ArticleRepository;
use SagePilot\Repository\ReferentielRepository;
use SagePilot\Security\Permission;

final class ArticleController extends Controller
{
    public function __construct(Contexte $ctx, private readonly ArticleRepository $articles, private readonly ReferentielRepository $referentiel)
    {
        parent::__construct($ctx);
    }

    public function liste(Request $r): Response
    {
        $page = max(1, $r->queryInt('page') ?? 1);
        $famille = $r->query('famille');
        $lignes = $this->articles->liste($r->query('q'), $famille, $r->query('sommeil') === '1', $page);

        return $this->page('articles/liste', 'Articles', [
            'lignes' => $lignes, 'page' => $page, 'total' => (int) ($lignes[0]['Total'] ?? 0),
            'recherche' => $r->query('q'), 'famille' => $famille, 'sommeil' => $r->query('sommeil') === '1',
            'familles' => $this->referentiel->familles(),
            'voirPrix' => $this->peut(Permission::ARTICLES_MODIFIER),
        ]);
    }

    public function fiche(Request $r): Response
    {
        $ref = $r->attribut('ref');
        $article = $this->articles->detail($ref) ?? throw HttpException::introuvable('Article introuvable.');

        return $this->page('articles/fiche', $article['AR_Design'], [
            'article' => $article,
            'stock' => $this->articles->stock($ref, $this->ctx->rbac->depotAutorise($this->utilisateur(), null)),
            'ventes' => $this->articles->ventes12Mois($ref),
            'peutModifier' => $this->peut(Permission::ARTICLES_MODIFIER),
            'erreurs' => [],
        ]);
    }

    public function modifier(Request $r): Response
    {
        $ref = $r->attribut('ref');
        $article = new Article(
            $ref,
            (string) $r->post('designation'),
            (float) str_replace([' ', ','], ['', '.'], (string) $r->post('prix_achat')),
            (float) str_replace([' ', ','], ['', '.'], (string) $r->post('prix_vente')),
            $r->post('sommeil') === '1',
        );
        $erreurs = $article->erreurs();
        if ($erreurs === []) {
            try {
                $this->articles->modifier($article);

                return $this->rediriger('/articles/' . rawurlencode($ref), 'succes', 'Article enregistré. La modification est tracée dans l\'audit (avant / après).');
            } catch (\PDOException $e) {
                $erreurs[] = $this->messageSql($e);
            }
        }
        $detail = $this->articles->detail($ref) ?? throw HttpException::introuvable('Article introuvable.');

        return $this->page('articles/fiche', $detail['AR_Design'], [
            'article' => $detail, 'stock' => $this->articles->stock($ref, null), 'ventes' => $this->articles->ventes12Mois($ref),
            'peutModifier' => true, 'erreurs' => $erreurs,
        ]);
    }
}
