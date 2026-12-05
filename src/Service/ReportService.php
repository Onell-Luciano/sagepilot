<?php

declare(strict_types=1);

namespace SagePilot\Service;

use SagePilot\Core\View;
use SagePilot\Domain\Periode;
use SagePilot\Repository\KpiRepository;
use SagePilot\Repository\ParametreRepository;
use SagePilot\Repository\RapportRepository;
use SagePilot\Repository\StockRepository;
use SagePilot\Security\AuditLogger;

/**
 * Édition pilotée : rapport mensuel CFO (PDF), généré à la demande ou
 * automatiquement le 1er du mois, archivé et envoyé par e-mail.
 */
final class ReportService
{
    public const TYPE_CFO = 'CFO_MENSUEL';

    public function __construct(
        private readonly KpiRepository $kpi,
        private readonly StockRepository $stock,
        private readonly RapportRepository $rapports,
        private readonly ParametreRepository $parametres,
        private readonly CommentaireAutomatique $commentaire,
        private readonly PdfRenderer $pdf,
        private readonly Mailer $mailer,
        private readonly View $vue,
        private readonly AuditLogger $journal,
        private readonly string $dossier,
    ) {
    }

    /** @return array<string, mixed> toutes les données du rapport (réutilisées par l'aperçu HTML et le PDF) */
    public function donneesCfo(string $mois): array
    {
        $m = Periode::mois($mois);
        $m1 = $m->moisPrecedent();
        $douzeMois = new Periode($m->debut->modify('-11 months'), $m->fin);

        $kpi = $this->kpi->kpi($m, null);
        $kpiM1 = $this->kpi->kpi($m1, null);
        $familles = $this->kpi->caFamille($m, $m1, null);
        $evolution = $this->kpi->ca13Mois($m->fin, null);

        $commentaire = $this->commentaire->rediger($kpi, $kpiM1, $familles, 'M-1', $kpi);
        if ((float) ($kpi['CA_HT_N1'] ?? 0) > 0) {
            $evoN1 = (float) $kpi['Evolution_CA'];
            $commentaire[] = sprintf('Sur un an (vs %s), le chiffre d\'affaires est en %s de %s.',
                Format::moisLong($m->debut->modify('-1 year')), $this->commentaire->sens($evoN1) === 'baisse' ? 'baisse' : 'hausse', Format::pct(abs($evoN1)));
        }

        return [
            'mois' => $mois,
            'periode' => $m,
            'kpi' => $kpi,
            'kpiM1' => $kpiM1,
            'familles' => $familles,
            'depots' => $this->kpi->caDepot($m),
            'clients' => $this->kpi->topClients($m, null, 5),
            'concentration' => $this->kpi->concentration($douzeMois, null),
            'abc' => $this->kpi->abcSynthese($douzeMois, null),
            'couverture' => $this->kpi->rotationSynthese(null),
            'sousMini' => array_slice($this->stock->sousMini(null), 0, 10),
            'fournisseurs' => array_slice($this->kpi->delaisFournisseurs(new Periode($m->debut->modify('-2 months'), $m->fin)), 0, 5),
            'evolution' => $evolution,
            'graphique' => GraphiqueSvg::dataUri(GraphiqueSvg::barres(
                array_map(static fn (array $l) => Format::mois((int) (new \DateTimeImmutable((string) $l['Mois']))->format('n')), $evolution),
                array_map(static fn (array $l) => (float) $l['CA_HT'], $evolution),
                array_map(static fn (int $i) => $i === count($evolution) - 1, array_keys($evolution)),
            )),
            'commentaire' => $commentaire,
        ];
    }

    /**
     * @param list<string>|null $destinataires null = destinataires paramétrés
     * @return array{id: int, fichier: string, envoye: bool, message: string}
     */
    public function genererCfo(string $mois, string $origine, string $utilisateur, bool $envoyer, ?array $destinataires = null): array
    {
        $donnees = $this->donneesCfo($mois);
        $html = $this->vue->rendre('pdf/rapport-cfo', $donnees + ['genereLe' => new \DateTimeImmutable(), 'genereParLogin' => $utilisateur], null);
        $contenu = $this->pdf->generer($html);

        if (!is_dir($this->dossier) && !mkdir($this->dossier, 0775, true) && !is_dir($this->dossier)) {
            throw new \RuntimeException('Dossier des rapports inaccessible.');
        }
        $nom = sprintf('rapport-cfo_%s_%s.pdf', $mois, date('Ymd-His'));
        file_put_contents($this->dossier . '/' . $nom, $contenu);

        $destinataires ??= array_values(array_filter(array_map('trim', explode(',', $this->parametres->valeur('CFO_DESTINATAIRES')))));
        $envoye = false;
        $message = 'Rapport généré.';
        if ($envoyer && $destinataires !== []) {
            try {
                $this->mailer->envoyer(
                    $destinataires,
                    'Rapport mensuel CFO — ' . Format::moisLong($donnees['periode']->debut),
                    $this->vue->rendre('emails/rapport-cfo', $donnees, null),
                    [$nom => $contenu],
                );
                $envoye = true;
                $message = 'Rapport généré et envoyé à ' . implode(', ', $destinataires) . '.';
            } catch (\Throwable $e) {
                $message = 'Rapport généré, mais l\'envoi a échoué : ' . $e->getMessage();
            }
        }

        $id = $this->rapports->enregistrer(self::TYPE_CFO, $mois, $nom, $envoyer ? implode(', ', $destinataires) : null, $envoye, $origine, $utilisateur, $message);
        $this->journal->journaliser('RAPPORT_CFO', "{$mois} ({$origine}) — {$message}", !$envoyer || $envoye, $utilisateur);

        return ['id' => $id, 'fichier' => $nom, 'envoye' => $envoye, 'message' => $message];
    }

    public function contenu(string $fichier): ?string
    {
        // Le nom vient de la base, mais on refuse tout chemin : seulement un nom de fichier du dossier
        if (basename($fichier) !== $fichier || !str_ends_with($fichier, '.pdf')) {
            return null;
        }
        $chemin = $this->dossier . '/' . $fichier;

        return is_file($chemin) ? (string) file_get_contents($chemin) : null;
    }
}
