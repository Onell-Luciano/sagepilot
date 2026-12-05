<?php

declare(strict_types=1);

namespace SagePilot\Service;

use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Rendu Markdown du wiki en mode sûr : le HTML saisi est échappé et les
 * liens « javascript: » sont refusés (pas de XSS stockée via le wiki).
 */
final class Markdown
{
    private readonly GithubFlavoredMarkdownConverter $convertisseur;

    public function __construct()
    {
        $this->convertisseur = new GithubFlavoredMarkdownConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }

    public function enHtml(string $markdown): string
    {
        // Les captures de docs/ sont servies par le wiki
        $markdown = preg_replace('#\]\((?:\./)?captures/([\w.-]+\.png)\)#', '](/wiki/captures/$1)', $markdown) ?? $markdown;

        return (string) $this->convertisseur->convert($markdown);
    }
}
