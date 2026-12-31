<?php

require_once __DIR__ . '/formats.php';


/**
 * Inserts a new flight record into the flights table.
 *
 * @param PDO    $conn    Active database connection.
 * @param string $code    Unique flight code.
 * @param string $city    City name.
 * @param string $country Country name.
 *
 * @return bool True on success, false on failure.
 *
 * @throws PDOException When the query fails (caught and reported via error()).
 */
function insertFlightInfo(PDO $conn, string $code, string $city, string $country): bool
{
    try {
        $sql = "INSERT INTO flights(code, city, country) VALUES(:code, :city, :country)";

        $statement = $conn->prepare($sql);
        return $statement->execute([
            ":code" => $code,
            ":city" => $city,
            ":country" => $country
        ]);
    } catch (PDOException $e) {
        error($e->getMessage());
    }
}

/**
 * Updates an existing flight record by ID.
 *
 * Also refreshes the updated_at timestamp.
 *
 * @param PDO    $conn    Active database connection.
 * @param int    $id      Flight record ID.
 * @param string $code    New flight code.
 * @param string $city    New city name.
 * @param string $country New country name.
 *
 * @return bool True if a row was updated, false if no matching row was found.
 *
 * @throws PDOException When the query fails (caught and reported via error()).
 */
function updateFlightInfo(PDO $conn, int $id, string $code, string $city, string $country): bool
{
    try {
        $sql = "UPDATE flights
                SET code = :code, city = :city, country = :country, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        $statement = $conn->prepare($sql);
        $statement->execute([
            ":id" => $id,
            ":code" => $code,
            ":city" => $city,
            ":country" => $country
        ]);
        return $statement->rowCount() > 0;
    } catch (PDOException $e) {
        error($e->getMessage());
    }
}

/**
 * Deletes a flight record by its code.
 *
 * @param PDO    $conn Active database connection.
 * @param string $code Flight code to delete.
 *
 * @return bool True if a row was deleted, false if no matching row was found.
 *
 * @throws PDOException When the query fails (caught and reported via error()).
 */
function deleteFlightInfo(PDO $conn, string $code): bool
{
    try {
        $sql = "DELETE FROM flights WHERE code = :code";

        $statement = $conn->prepare($sql);
        $statement->execute([":code" => $code]);
        return $statement->rowCount() > 0;
    } catch (PDOException $e) {
        error($e->getMessage());
    }
}

/**
 * Returns all flight records ordered by ID.
 *
 * @param PDO $conn Active database connection.
 *
 * @return array<int, array<string, mixed>> List of flight rows as associative arrays.
 *
 * @throws PDOException When the query fails (caught and reported via error()).
 */
function getFlights(PDO $conn): array
{
    try {
        return $conn->query("SELECT * FROM flights ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error($e->getMessage());
    }
}

/**
 * Inserts all flights in one transaction: if any of them fails, none are saved.
 *
 * @param PDO   $conn    Active database connection.
 * @param array<int, array<string, string>> $flights List of flights, each with
 *        'code', 'city' and 'country' keys.
 *
 * @return int Number of flights imported.
 *
 * @throws PDOException When a query fails; the transaction is rolled back and
 *         an error is reported via error().
 */
function importFlights(PDO $conn, array $flights): int
{
    $code = '';

    try {
        $conn->beginTransaction();
        $statement = $conn->prepare("INSERT INTO flights(code, city, country) VALUES(:code, :city, :country)");

        foreach ($flights as $flight) {
            $code = $flight['code'];
            $statement->execute([
                ":code" => $code,
                ":city" => $flight['city'],
                ":country" => $flight['country']
            ]);
        }

        $conn->commit();
        return count($flights);
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error("Nothing was imported, failed on flight '$code': " . $e->getMessage());
    }
}

/**
 * Writes all flights to a file, replacing it if it exists, and returns how many were written.
 *
 * @param PDO    $conn     Active database connection.
 * @param string $format   Output format, one of FORMATS (e.g. 'json', 'csv', 'xml').
 * @param string $location Destination file path.
 *
 * @return int Number of flights written to the file.
 *
 * @throws RuntimeException When the data is empty or the file cannot be written.
 * @throws Exception When encoding fails (caught and reported via error()).
 */
function exportFlights(PDO $conn, string $format, string $location): int
{
    $flights = getFlights($conn);
    if (count($flights) === 0) {
        error('Data is empty');
    }

    try {
        $content = encodeFlights($flights, $format);
    } catch (Exception $e) {
        error('Unable to export flights: ' . $e->getMessage());
    }

    if (@file_put_contents($location, $content) === false) {
        error("Unable to write file: $location");
    }

    return count($flights);
}
