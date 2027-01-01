<?php

const SAMPLE_FLIGHTS = [
    ['code' => 'JU4585', 'city' => 'Niš', 'country' => 'RS'],
    ['code' => 'JU380', 'city' => 'London, "City" & <East>', 'country' => 'GB'],
];

it('keeps flights intact when encoding and decoding', function (string $format) {
    expect(decodeFlights(encodeFlights(SAMPLE_FLIGHTS, $format), $format))->toBe(SAMPLE_FLIGHTS);
})->with(FORMATS);

it('writes readable unicode in JSON', function () {
    expect(encodeFlights(SAMPLE_FLIGHTS, 'json'))->toContain('Niš');
});

it('writes a CSV header', function () {
    expect(encodeFlights(SAMPLE_FLIGHTS, 'csv'))->toStartWith("code,city,country\n");
});

it('rejects an unknown format', function () {
    expect(fn () => encodeFlights(SAMPLE_FLIGHTS, 'yaml'))->toThrow(UnhandledMatchError::class)
        ->and(fn () => decodeFlights('', 'yaml'))->toThrow(UnhandledMatchError::class);
});

it('trims values, converts scalars to strings and drops extra fields', function () {
    $json = '[{"id": 7, "code": 123, "city": " Beograd ", "country": "RS"}]';

    expect(decodeFlights($json, 'json'))
        ->toBe([['code' => '123', 'city' => 'Beograd', 'country' => 'RS']]);
});

it('rejects records without a valid required field', function (string $record, string $field) {
    $json = '[{"code": "JU1", "city": "Beograd", "country": "RS"}, ' . $record . ']';

    expect(fn () => decodeFlights($json, 'json'))
        ->toThrow(RuntimeException::class, "Record 2 has no valid '$field'");
})->with([
    'missing code' => ['{"city": "Beograd", "country": "RS"}', 'code'],
    'blank city' => ['{"code": "JU2", "city": "  ", "country": "RS"}', 'city'],
    'nested country' => ['{"code": "JU2", "city": "Beograd", "country": ["RS"]}', 'country'],
    'not an object' => ['"JU2"', 'code'],
]);

it('rejects invalid JSON', function () {
    decodeFlights('{oops', 'json');
})->throws(JsonException::class);

it('rejects JSON that is not a list', function (string $json) {
    decodeFlights($json, 'json');
})->with(['object' => '{"code": "JU1"}', 'scalar' => '42'])
    ->throws(RuntimeException::class, 'JSON must be a list of flights');

it('reads CSV with a BOM, mixed-case headers, reordered columns and blank lines', function () {
    $csv = "\xEF\xBB\xBFCountry, CODE ,City\nRS,JU4585,Beograd\n\nGB,JU380,London\n";

    expect(decodeFlights($csv, 'csv'))->toBe([
        ['code' => 'JU4585', 'city' => 'Beograd', 'country' => 'RS'],
        ['code' => 'JU380', 'city' => 'London', 'country' => 'GB'],
    ]);
});

it('rejects CSV rows that do not match the header', function () {
    decodeFlights("code,city,country\nJU4585,Beograd\n", 'csv');
})->throws(RuntimeException::class, 'Record 1 does not match the CSV header');

it('rejects invalid XML', function () {
    decodeFlights('<flights><flight>', 'xml');
})->throws(RuntimeException::class, 'Invalid XML');

it('returns no flights for input without records', function (string $content, string $format) {
    expect(decodeFlights($content, $format))->toBe([]);
})->with([
    'json' => ['[]', 'json'],
    'empty csv' => ['', 'csv'],
    'csv header only' => ["code,city,country\n", 'csv'],
    'xml' => ['<flights/>', 'xml'],
]);
