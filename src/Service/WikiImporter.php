<?php

declare(strict_types=1);

namespace SagePilot\Service;

use SagePilot\Repository\WikiRepository;

/**
 * Importe la documentation du dépôt (docs/*.md) dans le wiki : une seule
 * source de vérité, lisible sur GitHub comme dans l'application.
 */
final class WikiImporter
{
    private const CATEGORIES = [
        'guide-utilisateur' => 'Guides',
        'procedure-sauvegarde-restauration' => 'Procédures d\'exploitation',
        'planification-windows' => 'Procédures d\'exploitation',
        'securite' => 'Architecture & sécurité',
        'architecture' => 'Architecture & sécurité',
        'performance' => 'Architecture & sécurité',
        'power-bi' => 'Guides',
        'sage100-correspondance' => 'Référence Sage 100',
    ];

    public function __construct(private readonly WikiRepository $wiki, private readonly string $dossier)
    {
    }

    /** @return list<string> pages importées */
    public function importer(bool $remplacer = false): array
    {
        $importees = [];
        foreach (glob($this->dossier . '/*.md') ?: [] as $fichier) {
            $slug = basename($fichier, '.md');
            if (!preg_match('/^[a-z0-9-]{1,80}$/', $slug) || (!$remplacer && $this->wiki->page($slug) !== null)) {
                continue;
            }
            $contenu = (string) file_get_contents($fichier);
            $titre = preg_match('/^#\s+(.+)$/m', $contenu, $m) ? trim($m[1]) : $slug;
            $this->wiki->enregistrer($slug, mb_substr($titre, 0, 150), self::CATEGORIES[$slug] ?? 'Documentation', $contenu, 'import-docs');
            $importees[] = $slug;
        }

        return $importees;
    }
}
