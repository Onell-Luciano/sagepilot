<?php

declare(strict_types=1);

namespace SagePilot\Security;

/** Catalogue des permissions vérifiées par le routeur et les contrôleurs. */
final class Permission
{
    public const DASHBOARD = 'dashboard.voir';
    public const ANALYSES = 'analyses.voir';
    public const STOCK = 'stock.voir';
    public const STOCK_SEUILS = 'stock.seuils';
    public const ARTICLES = 'articles.voir';
    public const ARTICLES_MODIFIER = 'articles.modifier';
    public const RAPPORTS = 'rapports.voir';
    public const RAPPORTS_GENERER = 'rapports.generer';
    public const ADMIN_SANTE = 'admin.sante';
    public const ADMIN_SAUVEGARDE = 'admin.sauvegarde';
    public const ADMIN_MAINTENANCE = 'admin.maintenance';
    public const UTILISATEURS = 'securite.utilisateurs';
    public const AUDIT = 'securite.audit';
    public const TICKETS = 'tickets.voir';
    public const TICKETS_CREER = 'tickets.creer';
    public const TICKETS_TRAITER = 'tickets.traiter';
    public const WIKI = 'wiki.voir';
    public const WIKI_EDITER = 'wiki.editer';
    public const PROFIL = 'profil';

    private function __construct()
    {
    }
}
