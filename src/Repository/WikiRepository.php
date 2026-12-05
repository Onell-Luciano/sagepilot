<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class WikiRepository extends ProcedureRepository
{
    /** @return list<array<string, mixed>> */
    public function liste(): array
    {
        return $this->lignes('dbo.sp_Wiki_Liste');
    }

    /** @return array<string, mixed>|null */
    public function page(string $slug): ?array
    {
        return $this->ligne('dbo.sp_Wiki_Lire', ['Slug' => $slug]);
    }

    public function enregistrer(string $slug, string $titre, string $categorie, string $contenu, string $par): void
    {
        $this->action('dbo.sp_Wiki_Enregistrer', ['Slug' => $slug, 'Titre' => $titre, 'Categorie' => $categorie, 'Contenu' => $contenu, 'Par' => $par]);
    }

    /** @return list<array<string, mixed>> */
    public function versions(string $slug): array
    {
        return $this->lignes('dbo.sp_Wiki_Versions', ['Slug' => $slug]);
    }
}
