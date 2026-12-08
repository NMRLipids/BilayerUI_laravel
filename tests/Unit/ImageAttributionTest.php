<?php

it('renders the credit text of an image attribution with its URLs as links', function () {
    $html = renderImageAttribution([
        'creditText' => '"POPC structure depiction" by LIPID MAPS® is licensed under CC BY 4.0 '
            . '(https://creativecommons.org/licenses/by/4.0/). Source: '
            . 'https://www.lipidmaps.org/databases/lmsd/LMGP01010005',
        'license' => [
            'spdx' => 'CC-BY-4.0',
            'name' => 'Creative Commons Attribution 4.0 International',
            'url' => 'https://creativecommons.org/licenses/by/4.0/',
        ],
        'source' => [
            'name' => 'LIPID MAPS®',
            'url' => 'https://www.lipidmaps.org/',
            'sameAs' => 'https://www.lipidmaps.org/databases/lmsd/LMGP01010005',
        ],
    ]);

    expect($html)->toBe(
        '&quot;POPC structure depiction&quot; by LIPID MAPS® is licensed under CC BY 4.0 ('
        . '<a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer">'
        . 'https://creativecommons.org/licenses/by/4.0/</a>). Source: '
        . '<a href="https://www.lipidmaps.org/databases/lmsd/LMGP01010005" target="_blank" rel="noopener noreferrer">'
        . 'https://www.lipidmaps.org/databases/lmsd/LMGP01010005</a>'
    );
});

it('keeps sentence punctuation out of the links', function () {
    $html = renderImageAttribution(
        '"TMCL 2D structure depiction" from PubChem CID 7906 '
        . '(https://pubchem.ncbi.nlm.nih.gov/compound/7906#section=2D-Structure), National Center for '
        . 'Biotechnology Information. See https://pubchem.ncbi.nlm.nih.gov/docs/citation-guidelines. '
        . 'Cite: doi:10.1093/nar/gkae1059'
    );

    expect($html)
        ->toContain('(<a href="https://pubchem.ncbi.nlm.nih.gov/compound/7906#section=2D-Structure" target="_blank" rel="noopener noreferrer">https://pubchem.ncbi.nlm.nih.gov/compound/7906#section=2D-Structure</a>), National')
        ->toContain('<a href="https://pubchem.ncbi.nlm.nih.gov/docs/citation-guidelines" target="_blank" rel="noopener noreferrer">https://pubchem.ncbi.nlm.nih.gov/docs/citation-guidelines</a>. Cite:')
        ->toEndWith('Cite: doi:10.1093/nar/gkae1059');
});

it('escapes the credit text and links only http(s) URLs', function () {
    $html = renderImageAttribution([
        'creditText' => '<script>alert(1)</script> javascript:alert(1) https://example.org/a?b=1&c="x"',
    ]);

    expect($html)
        ->not->toContain('<script>')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt; javascript:alert(1) ')
        ->toContain('<a href="https://example.org/a?b=1&amp;c=" target="_blank" rel="noopener noreferrer">https://example.org/a?b=1&amp;c=</a>&quot;x&quot;')
        ->and(substr_count($html, '<a '))->toBe(1);
});

it('renders nothing when there is no credit text', function (mixed $attribution) {
    expect(renderImageAttribution($attribution))->toBe('');
})->with([
    'null' => [null],
    'empty string' => ['  '],
    'no credit text' => [['license' => ['name' => 'CC BY 4.0', 'url' => 'https://creativecommons.org/licenses/by/4.0/']]],
    'non-string credit text' => [['creditText' => ['not', 'text']]],
]);
