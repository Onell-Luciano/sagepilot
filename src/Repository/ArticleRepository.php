<?php

declare(strict_types=1);

namespace SagePilot\Repository;

use SagePilot\Domain\Article;

final class ArticleRepository extends ProcedureRepository
{
    /** @return list<array<string, mixed>> */
    public function liste(?string $recherche, ?string $famille, bool $avecSommeil, int $page, int $taille = 25): array
    {
        return $this->lignes('dbo.sp_Article_Liste', [
            'Recherche' => $recherche, 'Famille' => $famille, 'AvecSommeil' => $avecSommeil, 'Page' => $page, 'TaillePage' => $taille,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function detail(string $reference): ?array
    {
        return $this->ligne('dbo.sp_Article_Detail', ['AR_Ref' => $reference]);
    }

    /** @return list<array<string, mixed>> */
    public function stock(string $reference, ?int $depot): array
    {
        return $this->lignes('dbo.sp_Article_Stock', ['AR_Ref' => $reference, 'DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function ventes12Mois(string $reference): array
    {
        return $this->lignes('dbo.sp_Article_Ventes12Mois', ['AR_Ref' => $reference]);
    }

    public function modifier(Article $a): void
    {
        $this->action('dbo.sp_Article_Modifier', [
            'AR_Ref' => $a->reference, 'AR_Design' => $a->designation,
            'AR_PrixAch' => (string) $a->prixAchat, 'AR_PrixVen' => (string) $a->prixVente, 'AR_Sommeil' => $a->enSommeil,
        ]);
    }
}
