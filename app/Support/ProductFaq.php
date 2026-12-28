<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

class ProductFaq
{
    /**
     * Extract question/answer pairs from <details><summary> blocks in product HTML.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public static function extract(?string $html): array
    {
        if (blank($html)) {
            return [];
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);
        $items = [];

        foreach ($xpath->query('//details[summary]') as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $summary = $xpath->query('./summary', $node)->item(0);

            if (! $summary) {
                continue;
            }

            $question = self::normalizeText($summary->textContent);
            $clone = $node->cloneNode(true);

            foreach ($xpath->query('./summary', $clone) as $summaryToRemove) {
                $summaryToRemove->parentNode?->removeChild($summaryToRemove);
            }

            $answer = self::normalizeText($clone->textContent);

            if ($question !== '' && $answer !== '') {
                $items[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }

        return $items;
    }

    private static function normalizeText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
