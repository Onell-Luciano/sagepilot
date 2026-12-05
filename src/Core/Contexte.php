<?php

declare(strict_types=1);

namespace SagePilot\Core;

use SagePilot\Security\AuditLogger;
use SagePilot\Security\Auth;
use SagePilot\Security\CsrfToken;
use SagePilot\Security\Rbac;

/** Dépendances communes à tous les contrôleurs. */
final class Contexte
{
    public function __construct(
        public readonly View $vue,
        public readonly Session $session,
        public readonly Auth $auth,
        public readonly Rbac $rbac,
        public readonly CsrfToken $csrf,
        public readonly AuditLogger $journal,
    ) {
    }
}
