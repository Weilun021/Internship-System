<?php
// Optional MariaDB concurrency rehearsal. Holds one synthetic Student row for
// 25 seconds and rolls back. It never confirms or changes an application.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$studentId = $argv[1] ?? '';
if (! ctype_digit($studentId) || (int) $studentId < 1) {
    fwrite(STDERR, "Usage: php hold_student_lock.php STUDENT_ID [APP_FOLDER]\n"); exit(1);
}
$root = realpath($argv[2] ?? dirname(__DIR__, 2).'/internship-system');
if (! $root || ! is_file($root.'/bootstrap/app.php')) { fwrite(STDERR, "Application folder missing.\n"); exit(1); }
$connection = null;
try {
    require $root.'/bootstrap/app.php';
    if (! app()->environment(['local', 'testing'])) throw new RuntimeException('Use local/testing only.');
    $connection = Illuminate\Database\Capsule\Manager::connection();
    if ($connection->getDriverName() !== 'mysql') throw new RuntimeException('MySQL/MariaDB is required.');
    $student = App\Models\User::findOrFail((int) $studentId);
    if ($student->role !== App\Enums\UserRole::Student || ! str_ends_with(strtolower($student->email), '@example.test')) {
        throw new RuntimeException('Use a synthetic @example.test Student.');
    }
    $connection->beginTransaction();
    App\Models\User::whereKey($student->id)->lockForUpdate()->firstOrFail();
    $connectionId = (int) $connection->selectOne('SELECT CONNECTION_ID() AS id')->id;
    echo "LOCK HELD: synthetic Student ".$student->id." for 25 seconds. Submit the two prepared requests now.\n";
    $maxWaiters = 0;
    $canInspect = true;
    for ($second = 0; $second < 25; $second++) {
        if ($canInspect) {
            try {
                $row = $connection->selectOne('SELECT COUNT(*) AS n FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX b ON b.trx_id = w.blocking_trx_id WHERE b.trx_mysql_thread_id = ?', [$connectionId]);
                $maxWaiters = max($maxWaiters, (int) $row->n);
                if ((int) $row->n > 0) echo 'Observed waiting transactions: '.(int) $row->n."\n";
            } catch (Throwable) {
                $canInspect = false;
                echo "Waiter inspection unavailable. Do not claim verified overlap from this helper.\n";
            }
        }
        sleep(1);
    }
    $connection->rollBack();
    echo "LOCK RELEASED. Maximum directly blocked transactions observed: ".$maxWaiters."\n";
    echo ($maxWaiters >= 2 ? 'At least two blocked transactions were observed; correlate with both browser requests and final counts.' : 'Two competing waiters were not established. Mark concurrent evidence inconclusive.')."\n";
} catch (Throwable $error) {
    if ($connection && $connection->transactionLevel() > 0) $connection->rollBack();
    fwrite(STDERR, "Lock demonstration unavailable. Check the synthetic ID, local MariaDB and database permissions. No application confirmation was performed by this helper.\n"); exit(1);
} finally {
    if ($connection && $connection->transactionLevel() > 0) $connection->rollBack();
}
