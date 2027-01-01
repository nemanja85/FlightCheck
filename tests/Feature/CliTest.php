<?php

beforeEach(function () {
    $this->sandbox = createSandbox();
});

afterEach(function () {
    removeDirectory($this->sandbox);
});

it('inserts, updates and deletes a flight', function () {
    $result = runCli($this->sandbox, 'insert', 'JU4585', 'Beograd', 'RS');
    expect($result['code'])->toBe(0)
        ->and($result['stdout'])->toContain('Flight added successfully!')
        ->and(sandboxFlights($this->sandbox))->toBe([['code' => 'JU4585', 'city' => 'Beograd', 'country' => 'RS']]);

    $result = runCli($this->sandbox, 'update', '1', 'JU4585', 'Novi Sad', 'RS');
    expect($result['code'])->toBe(0)
        ->and(sandboxFlights($this->sandbox))->toBe([['code' => 'JU4585', 'city' => 'Novi Sad', 'country' => 'RS']]);

    $result = runCli($this->sandbox, 'delete', 'JU4585');
    expect($result['code'])->toBe(0)
        ->and(sandboxFlights($this->sandbox))->toBe([]);
});

it('reports invalid arguments', function (string $command, array $arguments, string $message) {
    $result = runCli($this->sandbox, $command, ...$arguments);

    expect($result['code'])->toBe(1)
        ->and($result['stdout'])->toBe('')
        ->and($result['stderr'])->toContain($message);
})->with([
    'insert without code' => ['insert', [], 'Code is required'],
    'insert without city' => ['insert', ['JU1'], 'City is required'],
    'insert without country' => ['insert', ['JU1', 'Beograd'], 'Country is required'],
    'update without ID' => ['update', [], 'A numeric ID is required'],
    'update with text ID' => ['update', ['abc', 'JU1', 'Beograd', 'RS'], 'A numeric ID is required'],
    'update without code' => ['update', ['1'], 'Code is required'],
    'update without city' => ['update', ['1', 'JU1'], 'City is required'],
    'update without country' => ['update', ['1', 'JU1', 'Beograd'], 'Country is required'],
    'update unknown ID' => ['update', ['99', 'JU1', 'Beograd', 'RS'], 'Unable to update flight with ID: 99'],
    'delete without code' => ['delete', [], 'Code is required'],
    'delete unknown code' => ['delete', ['NOPE'], 'Unable to delete flight with code: NOPE'],
    'export without format' => ['export', [], 'Format is required'],
    'export unknown format' => ['export', ['yaml', 'out.yaml'], 'Format is not allowed'],
    'export without location' => ['export', ['json'], 'Location is required'],
    'export without flights' => ['export', ['json', 'out.json'], 'Data is empty'],
    'import without format' => ['import', [], 'Format is required'],
    'import unknown format' => ['import', ['yaml', 'in.yaml'], 'Format is not allowed'],
    'import without file' => ['import', ['json'], 'File path is required'],
    'import wrong extension' => ['import', ['json', 'in.csv'], 'Invalid file extension'],
    'import missing file' => ['import', ['json', 'missing.json'], 'File does not exist'],
]);

it('rejects duplicate flight codes', function () {
    runCli($this->sandbox, 'insert', 'JU4585', 'Beograd', 'RS');
    runCli($this->sandbox, 'insert', 'JU380', 'London', 'GB');
    $before = sandboxFlights($this->sandbox);

    $insert = runCli($this->sandbox, 'insert', 'JU4585', 'Paris', 'FR');
    $update = runCli($this->sandbox, 'update', '2', 'JU4585', 'Paris', 'FR');

    expect($insert['code'])->toBe(1)
        ->and($insert['stderr'])->toContain('UNIQUE constraint failed')
        ->and($update['code'])->toBe(1)
        ->and($update['stderr'])->toContain('UNIQUE constraint failed')
        ->and(sandboxFlights($this->sandbox))->toBe($before);
});

it('reports a missing database without creating one', function () {
    unlink("$this->sandbox/analytics.sqlite");

    $result = runCli($this->sandbox, 'insert', 'JU4585', 'Beograd', 'RS');

    expect($result['code'])->toBe(1)
        ->and($result['stderr'])->toContain('Database file not found')
        ->and("$this->sandbox/analytics.sqlite")->not->toBeFile();
});

it('imports a file that was exported', function (string $format) {
    runCli($this->sandbox, 'insert', 'JU4585', 'Niš', 'RS');
    runCli($this->sandbox, 'insert', 'JU380', 'London, "City" & <East>', 'GB');
    $flights = sandboxFlights($this->sandbox);

    // A folder as the location gets a default file name
    $export = runCli($this->sandbox, 'export', $format, $this->sandbox);
    expect($export['code'])->toBe(0)
        ->and($export['stdout'])->toContain('2 flight(s) exported')
        ->and("$this->sandbox/flights.$format")->toBeFile();

    runCli($this->sandbox, 'delete', 'JU4585');
    runCli($this->sandbox, 'delete', 'JU380');
    expect(sandboxFlights($this->sandbox))->toBe([]);

    $import = runCli($this->sandbox, 'import', $format, "flights.$format");
    expect($import['code'])->toBe(0)
        ->and($import['stdout'])->toContain('2 flight(s) imported')
        ->and(sandboxFlights($this->sandbox))->toBe($flights);
})->with(FORMATS);

it('does not overwrite an existing file when exporting', function () {
    runCli($this->sandbox, 'insert', 'JU4585', 'Beograd', 'RS');
    file_put_contents("$this->sandbox/out.json", 'keep me');

    $result = runCli($this->sandbox, 'export', 'json', 'out.json');

    expect($result['code'])->toBe(1)
        ->and($result['stderr'])->toContain('File already exists')
        ->and(file_get_contents("$this->sandbox/out.json"))->toBe('keep me');
});

it('reports an export location that cannot be written', function () {
    runCli($this->sandbox, 'insert', 'JU4585', 'Beograd', 'RS');

    $result = runCli($this->sandbox, 'export', 'json', 'missing/out.json');

    expect($result['code'])->toBe(1)
        ->and($result['stderr'])->toContain('Unable to write file');
});

it('imports nothing when one flight already exists', function () {
    runCli($this->sandbox, 'insert', 'JU4585', 'Beograd', 'RS');
    file_put_contents("$this->sandbox/in.csv", "code,city,country\nJU380,London,GB\nJU4585,Paris,FR\n");

    $result = runCli($this->sandbox, 'import', 'csv', 'in.csv');

    expect($result['code'])->toBe(1)
        ->and($result['stderr'])->toContain("Nothing was imported, failed on flight 'JU4585'")
        ->and(sandboxFlights($this->sandbox))->toBe([['code' => 'JU4585', 'city' => 'Beograd', 'country' => 'RS']]);
});

it('rejects import files without usable flights', function (string $content, string $message) {
    file_put_contents("$this->sandbox/in.json", $content);

    $result = runCli($this->sandbox, 'import', 'json', 'in.json');

    expect($result['code'])->toBe(1)
        ->and($result['stderr'])->toContain($message);
})->with([
    'invalid' => ['{oops', 'Unable to read flights'],
    'empty list' => ['[]', 'File contains no flights'],
]);
