<?php

declare(strict_types=1);

namespace SagePilot\Domain;

/** Article (F_ARTICLE) : règles de gestion appliquées avant tout envoi en base. */
final class Article
{
    public function __construct(
        public readonly string $reference,
        public readonly string $designation,
        public readonly float $prixAchat,
        public readonly float $prixVente,
        public readonly bool $enSommeil,
    ) {
    }

    /** @return list<string> */
    public function erreurs(): array
    {
        $erreurs = [];
        if (trim($this->designation) === '' || mb_strlen($this->designation) > 69) {
            $erreurs[] = 'La désignation est obligatoire (69 caractères au plus, comme dans Sage).';
        }
        if ($this->prixAchat < 0 || $this->prixVente < 0) {
            $erreurs[] = 'Les prix ne peuvent pas être négatifs.';
        }
        if ($this->prixVente < $this->prixAchat) {
            $erreurs[] = 'Le prix de vente est inférieur au prix d\'achat (vente à perte).';
        }

        return $erreurs;
    }

    public function tauxMarge(): float
    {
        return $this->prixVente > 0 ? round(100 * ($this->prixVente - $this->prixAchat) / $this->prixVente, 2) : 0.0;
    }
}
