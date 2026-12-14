<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Router;
use App\Core\Schema;
use App\Enums\AccountStatus;
use App\Mail\NotificationMailer;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as Database;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;

require dirname(__DIR__).'/bootstrap/app.php';

$command = $argv[1] ?? 'help';
if (PHP_SAPI !== 'cli') {
    exit(1);
}
try {
    switch ($command) {
        case 'routes':
            foreach (Router::all() as $route) {
                echo implode('|', $route->methods).' '.$route->path.' '.($route->getName() ?? '').PHP_EOL;
            }
            break;
        case 'migrate':
            if (! Schema::hasTable('migrations')) {
                Schema::create('migrations', function (Blueprint $table) {
                    $table->id();
                    $table->string('migration');
                    $table->integer('batch');
                });
            }
            $batch = (int) Database::table('migrations')->max('batch') + 1;
            foreach (glob(base_path('database/migrations/*.php')) as $file) {
                $name = pathinfo($file, PATHINFO_FILENAME);
                if (Database::table('migrations')->where('migration', $name)->exists()) {
                    continue;
                }
                (require $file)->up();
                Database::table('migrations')->insert(['migration' => $name, 'batch' => $batch]);
                echo 'Applied '.$name.PHP_EOL;
            }
            echo 'Schema is current.'.PHP_EOL;
            break;
        case 'mail:status':
            echo 'Mail driver: '.(in_array(config('mail.default'), ['smtp', 'log', 'array'], true) ? config('mail.default') : 'unsupported').PHP_EOL;
            echo 'Email verification: '.(\App\Support\EmailVerification::required() ? 'required' : 'local bypass enabled').PHP_EOL;
            foreach (['SMTP host' => 'mail.host', 'SMTP username' => 'mail.username', 'SMTP password' => 'mail.password', 'Sender address' => 'mail.from.address'] as $label => $key) {
                echo $label.': '.(filled(config($key)) ? 'configured' : 'missing').PHP_EOL;
            }
            echo 'Configuration presence is not proof of inbox delivery. No email was sent.'.PHP_EOL;
            break;
        case 'mail:work':
            $once = in_array('--once', $argv, true);
            do {
                $job = Database::transaction(function () {
                    $query = Database::table('jobs')->where('queue', 'native-mail')->where('available_at', '<=', time())
                        ->where(fn ($q) => $q->whereNull('reserved_at')->orWhere('reserved_at', '<', time() - 120));
                    $job = $query->lockForUpdate()->first();
                    if ($job) {
                        Database::table('jobs')->where('id', $job->id)->update(['reserved_at' => time(), 'attempts' => $job->attempts + 1]);
                    }

                    return $job;
                });
                if ($job) {
                    try {
                        $payload = json_decode($job->payload, true, 16, JSON_THROW_ON_ERROR);
                        $user = User::find($payload['recipient_id']);
                        if ($user && $user->status === AccountStatus::Active) {
                            app(NotificationMailer::class)->deliver($user->email, $payload['subject'], $payload['body']);
                        }
                        Database::table('jobs')->where('id', $job->id)->delete();
                    } catch (Throwable) {
                        if ($job->attempts >= 2) {
                            Database::transaction(function () use ($job) {
                                Database::table('failed_jobs')->insert([
                                    'uuid' => (string) Str::uuid(), 'connection' => 'native-database',
                                    'queue' => 'native-mail', 'payload' => $job->payload,
                                    'exception' => 'SMTP delivery failed after three attempts.', 'failed_at' => now(),
                                ]);
                                Database::table('jobs')->where('id', $job->id)->delete();
                            });
                        } else {
                            Database::table('jobs')->where('id', $job->id)->update(['reserved_at' => null, 'available_at' => time() + 60]);
                        }
                        echo 'Delivery failed; no private message data logged.'.PHP_EOL;
                    }
                }
                if (! $once && ! $job) {
                    sleep(2);
                }
            } while (! $once);
            break;
        case 'help':
            echo 'Commands: routes, migrate, mail:status, mail:work [--once]'.PHP_EOL;
            break;
        default:
            fwrite(STDERR, 'Unknown command. Use help for available commands.'.PHP_EOL);
            exit(1);
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Command failed ('.$error::class.'). Check private configuration.'.PHP_EOL);
    exit(1);
}
