<?php
use Illuminate\Support\Facades\DB;

test('the application returns a successful response', function () {
    $response = $this->get('/lipids');

    $response->assertStatus(200)
    ->assertSee('beta-octyl D-glucopyranoside')
    ->assertSee('N-palmitoyl-D-erythro-sphingosine')
    ->assertSee('DDOPC');
});

test('the correct InChIKey is shown for DOG', function () {
    $response = $this->get('/lipid/DOG');

    $response->assertStatus(200)->assertSee('1,2-dioleoyl-sn-glycerol');
});

test('the image attribution is rendered as text along with the lipid image', function () {
    // Stored the way UI_DB_Update.py stores bioschema_properties.imageAttribution.
    $propertyId = DB::table('properties')->insertGetId([
        'name' => 'imageAttribution',
        'description' => '',
        'value' => json_encode([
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
        ]),
        'unit' => '',
        'type' => 'string',
    ]);
    DB::table('lipid_properties')->insert([
        'lipid_id' => DB::table('lipids')->where('molecule', 'POPC')->value('id'),
        'property_id' => $propertyId,
    ]);

    $response = $this->get('/lipid/POPC');

    $response->assertStatus(200)
        ->assertSeeInOrder(['alt="Lipid Image"', '<figcaption'], false)
        ->assertSee('&quot;POPC structure depiction&quot; by LIPID MAPS® is licensed under CC BY 4.0', false)
        ->assertSee('<a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer">', false)
        ->assertSee('<a href="https://www.lipidmaps.org/databases/lmsd/LMGP01010005" target="_blank" rel="noopener noreferrer">', false)
        // Rendered with the image only, not as a raw JSON property.
        ->assertDontSee('imageAttribution')
        ->assertDontSee('creditText');
});

test('a lipid image without an attribution is shown without a credit', function () {
    $response = $this->get('/lipid/DOG');

    $response->assertStatus(200)
        ->assertSee('alt="Lipid Image"', false)
        ->assertDontSee('<figcaption', false);
});
