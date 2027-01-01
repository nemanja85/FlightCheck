<?php

require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/queries.php';

const PROJECT_ROOT = __DIR__ . '/..';

/**
 * Opens a database with the real schema. In memory unless a file path is given.
 */
function createDatabase(string $path = ':memory:'): PDO
{
    $pdo = new PDO("sqlite:$path");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec(file_get_contents(PROJECT_ROOT . '/schema.sql'));

    return $pdo;
}

/**
 * Copies the app into a temporary folder with an empty database.
 *
 * The commands look for the database next to their own folder, so running
 * the copies keeps the real analytics.sqlite untouched.
 */
function createSandbox(): string
{
    $sandbox = sys_get_temp_dir() . '/flightcheck-' . bin2hex(random_bytes(8));

    foreach (['cli', 'config', 'helpers'] as $folder) {
        mkdir("$sandbox/$folder", recursive: true);
        foreach (glob(PROJECT_ROOT . "/$folder/*") as $file) {
            copy($file, "$sandbox/$folder/" . basename($file));
        }
    }
    createDatabase("$sandbox/analytics.sqlite");

    return $sandbox;
}

function removeDirectory(string $directory): void
{
    foreach (array_diff(scandir($directory), ['.', '..']) as $entry) {
        $path = "$directory/$entry";
        is_dir($path) ? removeDirectory($path) : unlink($path);
    }
    rmdir($directory);
}

/**
 * Runs a command from the sandbox and returns its exit code and output.
 *
 * @return array{code: int, stdout: string, stderr: string}
 */
function runCli(string $sandbox, string $command, string ...$arguments): array
{
    $process = proc_open(
        [PHP_BINARY, "$sandbox/cli/$command", ...$arguments],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $sandbox,
    );
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);

    return ['code' => proc_close($process), 'stdout' => $stdout, 'stderr' => $stderr];
}

/**
 * Returns the code, city and country of every flight in the sandbox database.
 */
function sandboxFlights(string $sandbox): array
{
    return (new PDO("sqlite:$sandbox/analytics.sqlite"))
        ->query('SELECT code, city, country FROM flights ORDER BY id')
        ->fetchAll(PDO::FETCH_ASSOC);
}
