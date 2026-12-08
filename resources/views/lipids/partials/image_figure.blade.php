{{--
    Structure depiction with a one-line credit (imageAttribution, FAIRMD molecule schema 1.1).
    Expects $image (URL) and optionally $attribution (decoded imageAttribution array).

    The credit is set like a figure credit in a journal: source and licence, plus an
    author-year citation where the source asks to be cited, e.g.
        Image: LIPID MAPS®, CC BY 4.0.
        Image: PubChem CID 452110 (Kim et al., 2025), terms of reuse.
    Every part links to its record, licence or DOI; the full credit text and reference
    stay available as tooltips.
--}}
@php
    $attr = is_array($attribution ?? null) ? $attribution : null;
    $credit = null;
    if (!empty($attr)) {
        // Metadata is contributed YAML: take strings only (first entry of a list,
        // e.g. a schema.org sameAs list) and link only http(s) URLs.
        $str = function ($v) use (&$str): string {
            if (is_array($v)) return $str(reset($v) ?: '');
            return is_scalar($v) ? trim((string) $v) : '';
        };
        $url = fn ($v) => in_array(strtolower((string) parse_url($str($v), PHP_URL_SCHEME)), ['http', 'https'], true) ? $str($v) : '';
        $link = fn (string $href, string $text, string $rel = 'noopener noreferrer', string $title = '') => $href !== ''
            ? '<a href="' . e($href) . '" target="_blank" rel="' . $rel . '"' . ($title !== '' ? ' title="' . e($title) . '"' : '') . '>' . e($text) . '</a>'
            : e($text);

        $src = is_array($attr['source'] ?? null) ? $attr['source'] : [];
        $lic = is_array($attr['license'] ?? null) ? $attr['license'] : [];
        $cite = is_array($attr['citation'] ?? null) ? $attr['citation'] : [];
        $parts = [];

        // Source: database plus its record id where it asks for one (PubChem: "CID 452110"),
        // followed by an author-year citation, e.g. "(Kim et al., 2025)", when the source asks to be cited
        $srcText = trim($str($src['name'] ?? '') . ' ' . $str($src['identifier'] ?? ''));
        $citeName = $str($cite['name'] ?? '');
        if ($citeName !== '') {
            // AMA reference: "Kim S, Chen J, et al. Title. Journal. 2025;53:..."
            $authors = strstr($citeName, '. ', true) ?: $citeName;
            $surname = strtok($authors, ' ,');
            $multi = str_contains($authors, ',') || str_contains($authors, 'et al');
            preg_match('/\b((?:19|20)\d{2})\s*;/', $citeName, $y)
                || preg_match('/\b((?:19|20)\d{2})\b/', $citeName, $y);
            // An unparseable author list (initial first, no surname) degrades to "ref., 2021"
            $short = (preg_match('/^\p{Lu}[\p{L}\'-]+$/u', (string) $surname) ? $surname . ($multi ? ' et al.' : '') : 'ref.')
                . (isset($y[1]) ? ', ' . $y[1] : '');
            $citeHtml = '(' . $link($url($cite['url'] ?? ''), $short, 'noopener noreferrer', $citeName) . ')';
        }
        if ($srcText !== '') {
            $parts[] = $link($url($src['sameAs'] ?? '') ?: $url($src['url'] ?? ''), $srcText)
                . (isset($citeHtml) ? ' ' . $citeHtml : '');
        } elseif (isset($citeHtml)) {
            $parts[] = $citeHtml;
        }

        // Licence: the CC short form (CC BY-SA 3.0); terms that are no licence deed as "terms of reuse"
        $spdx = $str($lic['spdx'] ?? '');
        $licName = $str($lic['name'] ?? '');
        $termsUrl = $url($attr['usageInfo'] ?? '') ?: $url($lic['url'] ?? '');
        if ($spdx !== '') {
            $parts[] = $link($url($lic['url'] ?? ''), preg_replace('/^CC-(.+)-(\d.*)$/', 'CC $1 $2', $spdx),
                             'noopener noreferrer license', $licName);
        } elseif ($termsUrl !== '') {
            $parts[] = $link($termsUrl, 'terms of reuse', 'noopener noreferrer license', $licName);
        } elseif ($licName !== '') {
            $parts[] = e($licName);
        }

        $creditText = $str($attr['creditText'] ?? '');
        if ($parts) {
            $credit = 'Image: ' . implode(', ', $parts) . '.';
        } elseif ($creditText !== '') {
            $credit = e($creditText);   // nothing structured to build from: show the ready-made credit
        }
    }
@endphp
<figure class="lipid-figure mb-0">
    <img src="{{ $image }}" alt="Structure of {{ $name ?? 'the lipid' }}" class="img-fluid">
    @if($credit)
        <figcaption class="lipid-figure-credit" title="{{ $creditText ?? '' }}">{!! $credit !!}</figcaption>
    @endif
</figure>
