<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__).'/internship-system/bootstrap/app.php';

use App\Services\Setup\DemoDataImporter;

$mode = $argv[1] ?? '--help';
if (count($argv) > 2 || ! in_array($mode, ['--plan', '--import', '--verify', '--help'], true)) {
    fwrite(STDERR, "Use --plan, --import or --verify.\n");
    exit(1);
}
if ($mode === '--help') {
    echo "Demo accounts: 90 Students, 18 Companies, 10 Supervisors, 2 Admins (120 total).\n";
    echo "--plan: preview; --import: add the dataset once; --verify: check saved records and reports.\n";
    echo "Local/testing databases only. Existing records are never replaced. No email is sent.\n";
    exit;
}

try {
    $importer = new DemoDataImporter;
    $result = match ($mode) {
        '--plan' => $importer->plan(),
        '--import' => $importer->import(fn ($message) => print($message."\n")),
        '--verify' => $importer->verify(),
    };
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
} catch (Throwable $error) {
    // Database exceptions can contain credentials or complete SQL bindings.
    $message = $error instanceof DomainException ? $error->getMessage()
        : 'Operation failed ('.get_class($error).'). Check MySQL, the existing schema and private storage permissions. No SQL or credentials are displayed.';
    fwrite(STDERR, $message."\n");
    exit(1);
}
