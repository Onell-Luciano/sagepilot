<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\App;
use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\WikiRepository;
use SagePilot\Security\Permission;
use SagePilot\Service\Markdown;

final class WikiController extends Controller
{
    public function __construct(Contexte $ctx, private readonly WikiRepository $wiki, private readonly Markdown $markdown)
    {
        parent::__construct($ctx);
    }

    public function index(Request $r): Response
    {
        $pages = $this->wiki->liste();
        $parCategorie = [];
        foreach ($pages as $p) {
            $parCategorie[(string) $p['WP_Categorie']][] = $p;
        }

        return $this->page('wiki/index', 'Wiki & procédures', ['parCategorie' => $parCategorie, 'peutEditer' => $this->peut(Permission::WIKI_EDITER)]);
    }

    public function lire(Request $r): Response
    {
        $p = $this->wiki->page($r->attribut('slug')) ?? throw HttpException::introuvable('Page introuvable.');

        return $this->page('wiki/page', (string) $p['WP_Titre'], [
            'p' => $p, 'html' => $this->markdown->enHtml((string) $p['WP_Contenu']),
            'versions' => $this->wiki->versions((string) $p['WP_Slug']), 'peutEditer' => $this->peut(Permission::WIKI_EDITER),
        ]);
    }

    public function nouvelle(Request $r): Response
    {
        return $this->page('wiki/editer', 'Nouvelle page', ['p' => null, 'erreurs' => []]);
    }

    public function editer(Request $r): Response
    {
        $p = $this->wiki->page($r->attribut('slug')) ?? throw HttpException::introuvable('Page introuvable.');

        return $this->page('wiki/editer', 'Modifier : ' . $p['WP_Titre'], ['p' => $p, 'erreurs' => []]);
    }

    public function enregistrer(Request $r): Response
    {
        $slug = $r->attribut('slug') === 'nouvelle' ? $this->slug((string) $r->post('titre')) : $r->attribut('slug');
        $titre = trim((string) $r->post('titre'));
        $categorie = trim((string) $r->post('categorie')) ?: 'Documentation';
        $contenu = (string) $r->post('contenu');
        $erreurs = [];
        if ($titre === '' || $slug === '') {
            $erreurs[] = 'Le titre est obligatoire.';
        }
        if (trim($contenu) === '') {
            $erreurs[] = 'Le contenu est vide.';
        }
        if ($erreurs !== []) {
            return $this->page('wiki/editer', 'Modifier', ['p' => ['WP_Slug' => $slug, 'WP_Titre' => $titre, 'WP_Categorie' => $categorie, 'WP_Contenu' => $contenu], 'erreurs' => $erreurs]);
        }
        $this->wiki->enregistrer($slug, mb_substr($titre, 0, 150), mb_substr($categorie, 0, 50), $contenu, $this->utilisateur()->login);
        $this->ctx->journal->journaliser('WIKI_MODIFICATION', $slug);

        return $this->rediriger('/wiki/' . $slug, 'succes', 'Page enregistrée (la version précédente est archivée).');
    }

    /** Captures d'écran de docs/captures, servies au wiki (liste blanche par motif de nom) */
    public function capture(Request $r): Response
    {
        $fichier = $r->attribut('fichier');
        $chemin = App::RACINE . '/docs/captures/' . $fichier;
        if (!preg_match('/^[\w.-]+\.png$/', $fichier) || !is_file($chemin)) {
            throw HttpException::introuvable('Image introuvable.');
        }

        return new Response((string) file_get_contents($chemin), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function slug(string $titre): string
    {
        $t = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $titre) ?: strtolower($titre);

        return substr(trim((string) preg_replace('/[^a-z0-9]+/', '-', $t), '-'), 0, 80);
    }
}
