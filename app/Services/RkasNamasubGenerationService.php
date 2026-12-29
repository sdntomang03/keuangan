<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;

class RkasNamasubGenerationService
{
    /**
     * @return array<int, array{html_index: int, nama: string, deskripsi: string, namasub: string}>
     */
    public function extractItems(string $html): array
    {
        $document = new DOMDocument;
        $previousErrorMode = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8">'.$html,
                LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($document);
        $tableRows = $xpath->query('//table[.//thead//td[contains(normalize-space(.), "Uraian")]]/tbody/tr');

        if ($tableRows === false) {
            return [];
        }

        $kelompok = null;
        $subkelompok = null;
        $rincian = null;
        $items = [];

        foreach ($tableRows as $tableRow) {
            $cells = $xpath->query('./td', $tableRow);

            if ($cells === false) {
                continue;
            }

            $headingFound = false;

            foreach ($cells as $cell) {
                $colspan = $cell->getAttribute('colspan');
                $text = $this->normalizeText($cell->textContent);

                if ($text === '' || ! in_array($colspan, ['6', '5', '4'], true)) {
                    continue;
                }

                if ($colspan === '6') {
                    if (str_contains(mb_strtolower($text), 'grand total')) {
                        $kelompok = null;
                        $subkelompok = null;
                        $rincian = null;
                    } else {
                        $kelompok = $text;
                        $subkelompok = null;
                        $rincian = null;
                    }
                } elseif ($colspan === '5') {
                    $subkelompok = $text;
                    $rincian = null;
                } else {
                    $rincian = $text;
                }

                $headingFound = true;
                break;
            }

            if ($headingFound || $kelompok === null) {
                continue;
            }

            foreach ($cells as $cell) {
                $nameNode = $xpath->query(
                    './/span[contains(concat(" ", normalize-space(@class), " "), " text_blok ")]',
                    $cell
                )?->item(0);

                if (! $nameNode) {
                    continue;
                }

                $nama = $this->normalizeText($nameNode->textContent);

                if ($nama === '' || mb_strtolower($nama) === 'spesifikasi') {
                    continue;
                }

                $namasub = $this->resolveNamasub([$kelompok, $subkelompok, $rincian]);

                $items[] = [
                    'html_index' => count($items),
                    'nama' => $nama,
                    'deskripsi' => mb_substr($this->normalizeText($cell->textContent), 0, 1200),
                    'namasub' => $namasub,
                ];

                break;
            }
        }

        return $items;
    }

    /**
     * Prefer the deepest numbered heading, which is the namasub used by RKAS.
     *
     * @param  array<int, string|null>  $headings
     */
    private function resolveNamasub(array $headings): string
    {
        $namasub = '';
        $fallback = '';

        foreach ($headings as $heading) {
            if ($heading === null || $heading === '') {
                continue;
            }

            $heading = preg_replace('/^:+\s*/u', '', $this->normalizeText($heading)) ?? $heading;
            $fallback = $heading;

            if (preg_match('/^\d+(?:\.\d+)+\./u', $heading) === 1) {
                $namasub = $heading;
            }
        }

        return $namasub !== '' ? $namasub : $fallback;
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace("\u{00A0}", ' ', $text);
        $normalized = preg_replace('/\s+/u', ' ', $text);

        return trim($normalized ?? $text);
    }
}
