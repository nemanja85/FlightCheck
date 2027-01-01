<?php

// Failing queries end the process through error(), so they are covered in CliTest.

beforeEach(function () {
    $this->db = createDatabase();
});

it('inserts a flight', function () {
    expect(insertFlightInfo($this->db, 'JU4585', 'Beograd', 'RS'))->toBeTrue();

    $flights = getFlights($this->db);
    expect($flights)->toHaveCount(1)
        ->and($flights[0])->toMatchArray([
            'id' => 1,
            'code' => 'JU4585',
            'city' => 'Beograd',
            'country' => 'RS',
            'updated_at' => null,
        ])
        ->and($flights[0]['created_at'])->not->toBeNull();
});

it('stores values containing SQL literally', function () {
    $city = "'); DROP TABLE flights; --";
    insertFlightInfo($this->db, 'JU4585', $city, 'RS');

    expect(getFlights($this->db)[0]['city'])->toBe($city);
});

it('updates only the flight with the given ID', function () {
    insertFlightInfo($this->db, 'JU4585', 'Beograd', 'RS');
    insertFlightInfo($this->db, 'JU380', 'London', 'GB');

    expect(updateFlightInfo($this->db, 1, 'JU500', 'Paris', 'FR'))->toBeTrue();

    [$updated, $other] = getFlights($this->db);
    expect($updated)->toMatchArray(['id' => 1, 'code' => 'JU500', 'city' => 'Paris', 'country' => 'FR'])
        ->and($updated['updated_at'])->not->toBeNull()
        ->and($other)->toMatchArray(['code' => 'JU380', 'city' => 'London', 'updated_at' => null]);
});

it('returns false when updating an unknown ID', function () {
    expect(updateFlightInfo($this->db, 99, 'JU500', 'Paris', 'FR'))->toBeFalse();
});

it('deletes only the flight with the given code', function () {
    insertFlightInfo($this->db, 'JU4585', 'Beograd', 'RS');
    insertFlightInfo($this->db, 'JU380', 'London', 'GB');

    expect(deleteFlightInfo($this->db, 'JU4585'))->toBeTrue()
        ->and(array_column(getFlights($this->db), 'code'))->toBe(['JU380']);
});

it('returns false when deleting an unknown code', function () {
    expect(deleteFlightInfo($this->db, 'NOPE'))->toBeFalse();
});

it('returns an empty list when there are no flights', function () {
    expect(getFlights($this->db))->toBe([]);
});

it('imports flights and returns how many were added', function () {
    $imported = importFlights($this->db, [
        ['code' => 'JU4585', 'city' => 'Beograd', 'country' => 'RS'],
        ['code' => 'JU380', 'city' => 'London', 'country' => 'GB'],
    ]);

    expect($imported)->toBe(2)
        ->and(array_column(getFlights($this->db), 'code'))->toBe(['JU4585', 'JU380'])
        ->and($this->db->inTransaction())->toBeFalse();
});
