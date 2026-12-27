<?php

declare(strict_types=1);

namespace App\Services;

/** Turns text typed by administrators into safe HTML: blank lines, "## " headings and "- " lists. */
final class PlainText
{
    public static function toHtml(string $text): string
    {
        $html = '';
        $paragraph = [];
        $items = [];
        $flush = static function () use (&$html, &$paragraph, &$items): void {
            if ($paragraph !== []) {
                $html .= '<p>' . implode('<br>', $paragraph) . '</p>';
            }
            if ($items !== []) {
                $html .= '<ul><li>' . implode('</li><li>', $items) . '</li></ul>';
            }
            $paragraph = $items = [];
        };

        foreach (preg_split('/\R/u', trim($text)) ?: [] as $line) {
            $line = trim($line);
            $safe = htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if ($line === '') {
                $flush();
            } elseif (str_starts_with($line, '## ')) {
                $flush();
                $html .= '<h2>' . substr($safe, 3) . '</h2>';
            } elseif (str_starts_with($line, '- ')) {
                if ($paragraph !== []) {
                    $flush();
                }
                $items[] = substr($safe, 2);
            } else {
                if ($items !== []) {
                    $flush();
                }
                $paragraph[] = $safe;
            }
        }
        $flush();

        return $html;
    }
}
