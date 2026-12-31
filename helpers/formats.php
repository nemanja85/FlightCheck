<?php

const FORMATS = ['json', 'csv', 'xml'];
const REQUIRED_FIELDS = ['code', 'city', 'country'];

/**
 * Encodes a list of flight records into the requested output format.
 *
 * @param array<int, array<string, string>> $flights List of normalized flights.
 *        Each flight is an associative array keyed by required fields with string values.
 * @param string $format Target format. Allowed values: 'json', 'csv', 'xml'.
 *
 * @return string Encoded flight records as a string in the requested format.
 *
 * @throws JsonException When JSON encoding fails (JSON_THROW_ON_ERROR is enabled).
 * @throws UnhandledMatchError When $format is not one of 'json', 'csv' or 'xml'.
 */
function encodeFlights(array $flights, string $format): string
{
    return match ($format) {
        'json' => json_encode($flights, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL,
        'csv' => flightsToCsv($flights),
        'xml' => flightsToXml($flights),
    };
}

/**
 * Decodes flight records from a raw file content string and returns a normalized list.
 *
 * @param string $content Raw file contents (JSON, CSV or XML) containing flight records.
 * @param string $format  Source format. Allowed values: 'json', 'csv', 'xml'.
 *
 * @return array<int, array<string, string>> List of normalized flights. Each flight is an associative array keyed by REQUIRED_FIELDS with trimmed string values.
 *
 * @throws RuntimeException When a record is missing a required field or the field contains an empty or non-scalar value.
 * @throws UnhandledMatchError When $format is not one of 'json', 'csv' or 'xml'.
 */
function decodeFlights(string $content, string $format): array
{
    $rows = match ($format) {
        'json' => flightsFromJson($content),
        'csv' => flightsFromCsv($content),
        'xml' => flightsFromXml($content),
    };

    $flights = [];
    foreach (array_values($rows) as $index => $row) {
        $flight = [];
        foreach (REQUIRED_FIELDS as $field) {
            $value = is_array($row) ? ($row[$field] ?? '') : '';
            $value = is_scalar($value) ? trim((string) $value) : '';
            if ($value === '') {
                throw new RuntimeException("Record " . ($index + 1) . " has no valid '$field'");
            }
            $flight[$field] = $value;
        }
        $flights[] = $flight;
    }

    return $flights;
}

function flightsToCsv(array $flights): string
{
    $stream = fopen('php://temp', 'r+');
    fputcsv($stream, array_keys($flights[0]), ',', '"', '');
    foreach ($flights as $flight) {
        fputcsv($stream, $flight, ',', '"', '');
    }
    rewind($stream);

    return stream_get_contents($stream);
}

/**
 * Serializes a list of flights into an XML string.
 *
 * @param array<int, array<string, string>> $flights List of normalized flights.
 *        Each flight is an associative array with string values.
 *
 * @return string XML document containing all flights, encoded as UTF-8.
 *
 * @throws Exception When creating the SimpleXMLElement fails.
 */

function flightsToXml(array $flights): string
{
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><flights/>');
    foreach ($flights as $flight) {
        $node = $xml->addChild('flight');
        foreach ($flight as $field => $value) {
            $node->$field = (string) $value;
        }
    }

    return $xml->asXML();
}

/**
 * Decodes a JSON string into a list of flight record
 *
 * @param string $content Raw JSON content containing a list of flight records
 *
 * @return array<int, array<string string>> Decoded list of flight
 *  * @throws JsonException When the JSON is invalid or cannot be decoded.
 * @throws RuntimeException When the decoded value is not a list of flights.
 */

function flightsFromJson(string $content): array
{
    $rows = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($rows) || !array_is_list($rows)) {
        throw new RuntimeException('JSON must be a list of flights');
    }

    return $rows;
}

/**
 * Parses a CSV string into a list of flight records
 *
 * @param string $content Raw CSV content, optionally prefixed with a UTF-8 BOM
 * @return array<int, array<string string>> List off flights where each flight is an associative array keyed by normalized header names
 *  * @throws RuntimeException When a data row has a different column count than the header.
 */
function flightsFromCsv(string $content): array
{
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $content);
    rewind($stream);

    $header = fgetcsv($stream, null, ',', '"', '');
    if ($header === false) {
        return [];
    }
    $header = array_map(fn($name) => strtolower(trim((string) $name)), $header);

    $rows = [];
    while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
        if ($values === [null]) {
            continue;
        }
        if (count($values) !== count($header)) {
            throw new RuntimeException('Record ' . (count($rows) + 1) . ' does not match the CSV header');
        }
        $rows[] = array_combine($header, $values);
    }

    return $rows;
}

/**
 * Parses an XML string into a  list of flight records
 *
 * @param string $content Raw XML content containing flight records
 * @return array<int, array<string, string>> List of flights where each flight is an associative array of field names and string values
 */

/**
 * Parses an XML string into a list of flight records.
 *
 * @param string $content Raw XML content containing flight records.
 *
 * @return array<int, array<string, string>> List of flights where each flight is
 *         an associative array of field names and string values.
 *
 * @throws RuntimeException When the XML content is invalid or cannot be parsed.
 */
function flightsFromXml(string $content): array
{
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($content);
    if ($xml === false) {
        throw new RuntimeException('Invalid XML');
    }

    $rows = [];
    foreach ($xml->flight as $flight) {
        $row = [];
        foreach ($flight->children() as $field => $value) {
            $row[$field] = (string) $value;
        }
        $rows[] = $row;
    }

    return $rows;
}
