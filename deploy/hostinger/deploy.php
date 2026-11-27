<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Process\Process;

[$script, $operation, $path, $argument] = array_pad($argv, 4, null);

try {
    if ($operation === 'extract') {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('Invalid release ZIP.');
        }

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $entry = rtrim($name, '/');
            if (isset($entries[$entry]) || preg_match('~[\\\\\x00-\x1f\x7f]|(?:^|/)\.{1,2}(?:/|$)|//~', $name)
                || ! preg_match('~^(?:acadence(?:/|$)|public_html(?:/assets(?:/|$)|/(?:index\.html|index\.php|\.htaccess)$|/?$))~', $entry)
                || preg_match('~(?:^|/)(?:\.env(?:\.|/|$)|database\.sqlite$)|^acadence/bootstrap/cache/config\.php$~', $entry)
                || (str_starts_with($entry, 'public_html/assets/') && ! preg_match('~^public_html/assets/[a-zA-Z0-9_.-]+\.(?:js|css|woff2?|ttf|svg|png|jpe?g|webp|ico|gif|avif|json|map)$~', $entry))
                || (str_starts_with($entry, 'acadence/storage/') && ! str_ends_with($name, '/'))) {
                throw new RuntimeException('Unexpected or duplicate ZIP entry.');
            }
            $zip->getExternalAttributesIndex($i, $system, $attributes);
            if ($system === ZipArchive::OPSYS_UNIX && ! in_array(($attributes >> 16) & 0170000, [0, 0040000, 0100000], true)) {
                throw new RuntimeException('Release ZIP contains a link or special file.');
            }
            $entries[$entry] = ! str_ends_with($name, '/');
        }

        foreach (['acadence/artisan', 'acadence/vendor/autoload.php', 'acadence/start.sh', 'acadence/release.sh',
            'public_html/index.html', 'public_html/index.php', 'public_html/.htaccess'] as $required) {
            if (! ($entries[$required] ?? false)) {
                throw new RuntimeException("Release ZIP is missing {$required}.");
            }
        }
        if (! $zip->extractTo($argument) || ! $zip->close()) {
            throw new RuntimeException('Release ZIP could not be extracted.');
        }
        exit;
    }

    if ($operation === 'assets') {
        $html = file_get_contents($path.'/index.html');
        preg_match_all('~(?:src|href)=[\x22\x27](/assets/[a-zA-Z0-9_.-]+)[\x22\x27]~', $html, $matches);
        if ($matches[1] === []) {
            throw new RuntimeException('The React entry page does not reference any built assets.');
        }
        foreach (array_unique($matches[1]) as $asset) {
            if (! is_file($path.$asset)) {
                throw new RuntimeException("Missing built asset {$asset}.");
            }
            echo $asset, PHP_EOL;
        }
        exit;
    }

    if (! in_array($operation, ['pending', 'backup', 'check'], true)) {
        throw new RuntimeException('Unknown deployment helper operation.');
    }
    require $path.'/vendor/autoload.php';
    $app = require $path.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $connection = $app->make('db')->connection();
    if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
        throw new RuntimeException('The live connection must use MySQL or MariaDB.');
    }

    if ($operation === 'check') {
        $connection->selectOne('SELECT 1');
        if (! $app->make('config')->get('app.key') || $app->isDownForMaintenance()) {
            throw new RuntimeException('The application key is missing or the app is already in maintenance mode.');
        }
        exit;
    }

    if ($operation === 'pending') {
        $migrator = $app->make('migrator');
        if (! $migrator->repositoryExists()) {
            throw new RuntimeException('The current site is missing its migrations table.');
        }
        $files = $migrator->getMigrationFiles([...$migrator->paths(), $app->databasePath('migrations')]);
        echo array_diff(array_keys($files), $migrator->getRepository()->getRan()) === [] ? 'no' : 'yes';
        exit;
    }

    $config = $connection->getConfig();
    $defaults = tempnam(dirname($argument), '.mysql-');
    if ($defaults === false) {
        throw new RuntimeException('Could not prepare private backup settings.');
    }
    try {
        $options = ['host' => $config['host'], 'port' => $config['port'], 'user' => $config['username'],
            'password' => $config['password'], 'socket' => $config['unix_socket'] ?? ''];
        $contents = "[client]\n";
        foreach (array_filter($options, fn ($value) => $value !== '' && $value !== null) as $key => $value) {
            $quoted = addcslashes((string) $value, "\\\"\n\r\t");
            $contents .= $key.'="'.$quoted."\"\n";
        }
        if (! chmod($defaults, 0600) || file_put_contents($defaults, $contents) !== strlen($contents)) {
            throw new RuntimeException('Could not save private backup settings.');
        }
        $dump = new Process(['mysqldump', '--defaults-file='.$defaults, '--single-transaction', '--quick',
            '--skip-lock-tables', '--no-tablespaces', '--result-file='.$argument, '--', $connection->getDatabaseName()]);
        if ($dump->setTimeout(300)->run() !== 0 || ! is_file($argument) || filesize($argument) === 0) {
            throw new RuntimeException('Database backup failed.');
        }
    } finally {
        unlink($defaults);
    }
} catch (Throwable $exception) {
    // Connection, process and framework exceptions can include private settings.
    fwrite(STDERR, get_class($exception) === RuntimeException::class
        ? $exception->getMessage().PHP_EOL : "Deployment helper failed during {$operation}.\n");
    exit(1);
}
