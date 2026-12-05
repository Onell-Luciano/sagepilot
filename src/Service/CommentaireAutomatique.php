<?php

declare(strict_types=1);

namespace SagePilot\Service;

/**
 * Commentaire de gestion rédigé automatiquement à partir des chiffres :
 * « CA en hausse de 12 % vs M-1, porté par la famille Informatique ».
 * Logique pure (aucun accès base) : entièrement testée unitairement.
 */
final class CommentaireAutomatique
{
    /** Écart en dessous duquel on parle de stabilité. */
    private const SEUIL_STABLE = 2.0;

    /**
     * @param array<string, mixed>       $courant    KPI de la période (CA_HT, Taux_Marge…)
     * @param array<string, mixed>       $precedent  KPI de la période de comparaison
     * @param list<array<string, mixed>> $familles   avec FA_Intitule, CA_HT, CA_Ref, Ecart
     * @param array<string, mixed>       $alertes    NbRuptures, NbSousMini
     * @return list<string>
     */
    public function rediger(array $courant, array $precedent, array $familles, string $libelleComparaison = 'M-1', array $alertes = []): array
    {
        $phrases = [];
        $ca = (float) ($courant['CA_HT'] ?? 0);
        $caRef = (float) ($precedent['CA_HT'] ?? 0);

        if ($caRef > 0) {
            $evolution = 100 * ($ca - $caRef) / $caRef;
            $sens = $this->sens($evolution);
            $phrase = $sens === 'stable'
                ? sprintf('Chiffre d\'affaires stable vs %s (%s)', $libelleComparaison, Format::pct($evolution, true))
                : sprintf('Chiffre d\'affaires en %s de %s vs %s', $sens, Format::pct(abs($evolution)), $libelleComparaison);
            $moteur = $this->moteur($familles, $evolution);
            if ($moteur !== null && $sens !== 'stable') {
                $phrase .= sprintf(', %s par la famille %s (%s%s)', $evolution > 0 ? 'porté' : 'pénalisé',
                    $moteur['FA_Intitule'], (float) $moteur['Ecart'] > 0 ? '+' : '−', Format::montantCourt(abs((float) $moteur['Ecart'])));
            }
            $phrases[] = $phrase . '.';
        } elseif ($ca > 0) {
            $phrases[] = sprintf('Chiffre d\'affaires de %s, sans point de comparaison sur %s.', Format::montantCourt($ca), $libelleComparaison);
        }

        if (isset($courant['Taux_Marge'], $precedent['Taux_Marge']) && $caRef > 0) {
            $ecart = (float) $courant['Taux_Marge'] - (float) $precedent['Taux_Marge'];
            $phrases[] = abs($ecart) < 0.3
                ? sprintf('Taux de marge stable à %s.', Format::pct($courant['Taux_Marge']))
                : sprintf('Taux de marge à %s (%s), %s.', Format::pct($courant['Taux_Marge']), Format::points($ecart),
                    $ecart > 0 ? 'meilleur mix produits ou moins de remises' : 'à surveiller : remises ou mix moins favorable');
        }

        $ruptures = (int) ($alertes['NbRuptures'] ?? 0);
        $sousMini = (int) ($alertes['NbSousMini'] ?? 0);
        if ($ruptures + $sousMini > 0) {
            $phrases[] = sprintf('Stock : %d rupture%s et %d article%s sous le seuil minimum à réapprovisionner.',
                $ruptures, $ruptures > 1 ? 's' : '', $sousMini, $sousMini > 1 ? 's' : '');
        }

        return $phrases;
    }

    public function sens(float $evolution): string
    {
        return match (true) {
            abs($evolution) < self::SEUIL_STABLE => 'stable',
            $evolution > 0 => 'hausse',
            default => 'baisse',
        };
    }

    /**
     * Famille qui explique le plus la variation, dans le sens de la variation.
     *
     * @param list<array<string, mixed>> $familles
     * @return array<string, mixed>|null
     */
    public function moteur(array $familles, float $evolution): ?array
    {
        $candidates = array_filter($familles, static fn (array $f) => $evolution >= 0 ? (float) $f['Ecart'] > 0 : (float) $f['Ecart'] < 0);
        if ($candidates === []) {
            return null;
        }
        usort($candidates, static fn (array $a, array $b) => abs((float) $b['Ecart']) <=> abs((float) $a['Ecart']));

        return $candidates[0];
    }
}
