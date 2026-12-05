<?php

declare(strict_types=1);

namespace SagePilot\Service;

/**
 * Graphiques SVG générés côté serveur, pour le PDF (Dompdf n'exécute pas
 * de JavaScript). Dans l'application web, Chart.js prend le relais.
 */
final class GraphiqueSvg
{
    /**
     * Histogramme simple avec ligne de référence optionnelle.
     *
     * @param list<string> $libelles
     * @param list<float>  $valeurs
     * @param list<bool>   $miseEnAvant barres colorées en accent (ex. le mois du rapport)
     */
    public static function barres(array $libelles, array $valeurs, array $miseEnAvant = [], int $largeur = 720, int $hauteur = 220): string
    {
        $mg = ['h' => 14, 'd' => 6, 'b' => 26, 'g' => 52];
        $zoneL = $largeur - $mg['g'] - $mg['d'];
        $zoneH = $hauteur - $mg['h'] - $mg['b'];
        $max = max(1.0, ...array_map('floatval', $valeurs ?: [1]));
        $pas = self::pasRond($max / 4);
        $plafond = $pas * ceil($max / $pas);
        $n = max(1, count($valeurs));
        $col = $zoneL / $n;
        $barre = $col * 0.62;
        $y = static fn (float $v): float => $mg['h'] + $zoneH - ($v / $plafond) * $zoneH;

        $svg = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" font-family="DejaVu Sans, sans-serif">', $largeur, $hauteur, $largeur, $hauteur);
        for ($v = 0.0; $v <= $plafond + 0.001; $v += $pas) {
            $yy = round($y($v), 1);
            $svg .= sprintf('<line x1="%d" x2="%d" y1="%s" y2="%s" stroke="#e3e6eb" stroke-width="1"/>', $mg['g'], $largeur - $mg['d'], $yy, $yy);
            $svg .= sprintf('<text x="%d" y="%s" font-size="9" fill="#6b7280" text-anchor="end">%s</text>', $mg['g'] - 6, $yy + 3, self::abrege($v));
        }
        foreach ($valeurs as $i => $v) {
            $x = $mg['g'] + $i * $col + ($col - $barre) / 2;
            $haut = $y((float) $v);
            $svg .= sprintf(
                '<rect x="%s" y="%s" width="%s" height="%s" rx="2" fill="%s"/>',
                round($x, 1), round($haut, 1), round($barre, 1), round($mg['h'] + $zoneH - $haut, 1),
                ($miseEnAvant[$i] ?? false) ? '#0f766e' : '#99d5cc',
            );
            $svg .= sprintf('<text x="%s" y="%d" font-size="9" fill="#374151" text-anchor="middle">%s</text>',
                round($mg['g'] + ($i + 0.5) * $col, 1), $hauteur - 8, htmlspecialchars($libelles[$i] ?? '', ENT_XML1));
        }

        return $svg . '</svg>';
    }

    /** Source <img> utilisable par Dompdf */
    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /** Pas de graduation « rond » : 1, 2 ou 5 × 10^n */
    public static function pasRond(float $brut): float
    {
        $puissance = 10 ** floor(log10(max($brut, 1)));
        foreach ([1, 2, 5, 10] as $f) {
            if ($brut <= $f * $puissance) {
                return $f * $puissance;
            }
        }

        return 10 * $puissance;
    }

    public static function abrege(float $v): string
    {
        return match (true) {
            $v >= 1e9 => Format::nombre($v / 1e9, 1) . ' Md',
            $v >= 1e6 => Format::nombre($v / 1e6) . ' M',
            $v >= 1e3 => Format::nombre($v / 1e3) . ' k',
            default => Format::nombre($v),
        };
    }
}
