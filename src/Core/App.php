<?php

declare(strict_types=1);

namespace SagePilot\Core;

use SagePilot\Controller as C;
use SagePilot\Security\AuditLogger;
use SagePilot\Security\Auth;
use SagePilot\Security\CsrfToken;
use SagePilot\Security\Permission as P;
use SagePilot\Security\Rbac;
use SagePilot\Service\ReportService;
use SagePilot\Service\WikiImporter;

/**
 * Noyau : assemblage des services, table des routes, et cycle d'une
 * requête (session → authentification → mot de passe à changer →
 * permission RBAC → jeton CSRF → contrôleur).
 */
final class App
{
    public const RACINE = __DIR__ . '/../..';

    public function __construct(private readonly Container $c)
    {
    }

    public static function conteneur(Config $config): Container
    {
        $c = new Container();
        $c->definir(Config::class, static fn () => $config);
        $c->definir(View::class, static fn () => new View(self::RACINE . '/templates'));
        $c->definir(Database::class, static fn () => new Database($config));
        $c->definir(ReportService::class, static fn (Container $c) => new ReportService(
            $c->get(\SagePilot\Repository\KpiRepository::class), $c->get(\SagePilot\Repository\StockRepository::class),
            $c->get(\SagePilot\Repository\RapportRepository::class), $c->get(\SagePilot\Repository\ParametreRepository::class),
            $c->get(\SagePilot\Service\CommentaireAutomatique::class), $c->get(\SagePilot\Service\PdfRenderer::class),
            $c->get(\SagePilot\Service\Mailer::class), $c->get(View::class), $c->get(AuditLogger::class),
            self::RACINE . '/var/rapports',
        ));
        $c->definir(WikiImporter::class, static fn (Container $c) => new WikiImporter(
            $c->get(\SagePilot\Repository\WikiRepository::class), self::RACINE . '/docs',
        ));

        return $c;
    }

    public static function routes(): Router
    {
        return (new Router())
            ->get('/connexion', [C\AuthController::class, 'formulaire'], publique: true)
            ->post('/connexion', [C\AuthController::class, 'connexion'], publique: true)
            ->post('/deconnexion', [C\AuthController::class, 'deconnexion'])
            ->get('/mot-de-passe', [C\AuthController::class, 'formulaireMotDePasse'])
            ->post('/mot-de-passe', [C\AuthController::class, 'changerMotDePasse'])

            ->get('/', [C\DashboardController::class, 'index'])
            ->get('/analyses/abc', [C\AnalyseController::class, 'abc'], P::ANALYSES)
            ->get('/analyses/stock', [C\AnalyseController::class, 'stock'], P::ANALYSES)
            ->get('/analyses/fournisseurs', [C\AnalyseController::class, 'fournisseurs'], P::ANALYSES)

            ->get('/stock', [C\StockController::class, 'index'], P::STOCK)
            ->post('/stock/seuils', [C\StockController::class, 'seuils'], P::STOCK_SEUILS)
            ->get('/articles', [C\ArticleController::class, 'liste'], P::ARTICLES)
            ->get('/articles/{ref}', [C\ArticleController::class, 'fiche'], P::ARTICLES)
            ->post('/articles/{ref}', [C\ArticleController::class, 'modifier'], P::ARTICLES_MODIFIER)

            ->get('/rapports', [C\RapportController::class, 'index'], P::RAPPORTS)
            ->get('/rapports/apercu', [C\RapportController::class, 'apercu'], P::RAPPORTS)
            ->post('/rapports/cfo', [C\RapportController::class, 'generer'], P::RAPPORTS_GENERER)
            ->get('/rapports/{id}/pdf', [C\RapportController::class, 'telecharger'], P::RAPPORTS)

            ->get('/admin', [C\AdminController::class, 'index'], P::ADMIN_SANTE)
            ->post('/admin/sauvegarde', [C\AdminController::class, 'sauvegarder'], P::ADMIN_SAUVEGARDE)
            ->post('/admin/restauration-test', [C\AdminController::class, 'restaurer'], P::ADMIN_SAUVEGARDE)
            ->post('/admin/maintenance', [C\AdminController::class, 'maintenance'], P::ADMIN_MAINTENANCE)
            ->post('/admin/taches/{code}', [C\AdminController::class, 'lancerTache'], P::ADMIN_SANTE)

            ->get('/securite/utilisateurs', [C\SecuriteController::class, 'utilisateurs'], P::UTILISATEURS)
            ->get('/securite/utilisateurs/nouveau', [C\SecuriteController::class, 'nouveau'], P::UTILISATEURS)
            ->post('/securite/utilisateurs', [C\SecuriteController::class, 'creer'], P::UTILISATEURS)
            ->get('/securite/utilisateurs/{id}', [C\SecuriteController::class, 'fiche'], P::UTILISATEURS)
            ->post('/securite/utilisateurs/{id}', [C\SecuriteController::class, 'modifier'], P::UTILISATEURS)
            ->post('/securite/utilisateurs/{id}/mot-de-passe', [C\SecuriteController::class, 'reinitialiser'], P::UTILISATEURS)
            ->post('/securite/utilisateurs/{id}/deverrouiller', [C\SecuriteController::class, 'deverrouiller'], P::UTILISATEURS)
            ->get('/securite/audit', [C\SecuriteController::class, 'audit'], P::AUDIT)
            ->get('/securite/droits', [C\SecuriteController::class, 'droits'], P::AUDIT)

            ->get('/tickets', [C\TicketController::class, 'liste'], P::TICKETS)
            ->get('/tickets/nouveau', [C\TicketController::class, 'nouveau'], P::TICKETS_CREER)
            ->post('/tickets', [C\TicketController::class, 'creer'], P::TICKETS_CREER)
            ->get('/tickets/{id}', [C\TicketController::class, 'fiche'], P::TICKETS)
            ->post('/tickets/{id}/commentaire', [C\TicketController::class, 'commenter'], P::TICKETS)
            ->post('/tickets/{id}/statut', [C\TicketController::class, 'statut'], P::TICKETS_TRAITER)

            ->get('/wiki', [C\WikiController::class, 'index'], P::WIKI)
            ->get('/wiki/nouvelle', [C\WikiController::class, 'nouvelle'], P::WIKI_EDITER)
            ->get('/wiki/captures/{fichier}', [C\WikiController::class, 'capture'], P::WIKI)
            ->get('/wiki/{slug}', [C\WikiController::class, 'lire'], P::WIKI)
            ->get('/wiki/{slug}/modifier', [C\WikiController::class, 'editer'], P::WIKI_EDITER)
            ->post('/wiki/{slug}', [C\WikiController::class, 'enregistrer'], P::WIKI_EDITER);
    }

    public function traiter(Request $requete): Response
    {
        $vue = $this->c->get(View::class);
        $vue->partager('utilisateur', null);
        try {
            $session = $this->c->get(Session::class);
            $session->demarrer(($_SERVER['HTTPS'] ?? '') === 'on');
            $csrf = $this->c->get(CsrfToken::class);
            $vue->partager('csrf', $csrf);
            $vue->partager('chemin', $requete->chemin);
            $vue->partager('rbac', $this->c->get(Rbac::class));
            $vue->partager('session', $session);

            $vue->partager('utilisateur', null);
            $auth = $this->c->get(Auth::class);
            $journal = $this->c->get(AuditLogger::class);
            $utilisateur = $auth->utilisateur();
            $journal->contexte($utilisateur, $requete->ip());
            $vue->partager('utilisateur', $utilisateur);

            [$route, $params] = self::routes()->trouver($requete->methode, $requete->chemin);

            if (!$route->publique) {
                if ($utilisateur === null) {
                    return Response::redirection('/connexion' . ($requete->methode === 'GET' && $requete->chemin !== '/' ? '?retour=' . rawurlencode($requete->chemin) : ''));
                }
                $this->c->get(Database::class)->definirUtilisateur($utilisateur->login);
                if ($utilisateur->doitChangerMotDePasse && !in_array($requete->chemin, ['/mot-de-passe', '/deconnexion'], true)) {
                    return Response::redirection('/mot-de-passe');
                }
                if ($route->permission !== null && !$this->c->get(Rbac::class)->peut($utilisateur, $route->permission)) {
                    $journal->journaliser('ACCES_REFUSE', "{$requete->methode} {$requete->chemin}", false);
                    throw HttpException::interdit();
                }
            }

            if ($requete->estPost() && !$csrf->verifier($requete->post('_csrf'))) {
                $journal->journaliser('CSRF_INVALIDE', $requete->chemin, false);
                throw new HttpException(403, 'Le formulaire a expiré ou n\'est pas valide. Rechargez la page et recommencez.');
            }

            [$classe, $methode] = $route->action;
            $controleur = $this->c->get($classe);

            return $controleur->$methode($requete->avecAttributs($params));
        } catch (HttpException $e) {
            return Response::html($vue->rendre('erreur', ['titre' => 'Erreur ' . $e->statut, 'statut' => $e->statut, 'message' => $e->getMessage()]), $e->statut);
        } catch (\PDOException $e) {
            error_log((string) $e);

            return Response::html($vue->rendre('erreur', ['titre' => 'Service indisponible', 'statut' => 503,
                'message' => 'La base de données ne répond pas ou a refusé l\'opération. L\'incident a été journalisé.']), 503);
        } catch (\Throwable $e) {
            error_log((string) $e);

            return Response::html($vue->rendre('erreur', ['titre' => 'Erreur', 'statut' => 500, 'message' => 'Une erreur inattendue est survenue.']), 500);
        }
    }
}
