<?php

const FORMATS = ['json', 'csv', 'xml'];
const REQUIRED_FIELDS = ['code', 'city', 'country'];

function encodeFlights(array $flights, string $format): string
{
    return match ($format) {
        'json' => json_encode($flights, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL,
        'csv' => flightsToCsv($flights),
        'xml' => flightsToXml($flights),
    };
}

/**
 * Parses file contents into a list of ['code' => ..., 'city' => ..., 'country' => ...].
 * Other fields (id, created_at, updated_at) are ignored, the database sets them.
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

function flightsToXml(array $flights): string
{
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><flights/>');
    foreach ($flights as $flight) {
        $node = $xml->addChild('flight');
        foreach ($flight as $field => $value) {
            // Assigning the property, unlike addChild(), escapes characters such as &
            $node->$field = (string) $value;
        }
    }

    return $xml->asXML();
}

function flightsFromJson(string $content): array
{
    $rows = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    if (!is_array($rows) || !array_is_list($rows)) {
        throw new RuntimeException('JSON must be a list of flights');
    }

    return $rows;
}

function flightsFromCsv(string $content): array
{
    // Excel puts a UTF-8 byte order mark at the start of the file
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
            continue; // blank line
        }
        if (count($values) !== count($header)) {
            throw new RuntimeException('Record ' . (count($rows) + 1) . ' does not match the CSV header');
        }
        $rows[] = array_combine($header, $values);
    }

    return $rows;
}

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
