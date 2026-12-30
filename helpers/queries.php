<?php

require_once __DIR__ . '/formats.php';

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
 * The format must be one of FORMATS.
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
