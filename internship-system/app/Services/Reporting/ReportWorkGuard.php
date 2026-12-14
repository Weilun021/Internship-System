<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Core\RateLimiter;
use App\Models\User;

final class ReportWorkGuard
{
    private $lock;
    private ?string $memoryLimit = null;
    private ?int $timeLimit = null;

    public function __construct(User $actor, bool $export)
    {
        $key = hash('sha256', $actor->id.'|'.$actor->email);
        $directory = storage_path('framework/report-locks');
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            abort(503, 'Reporting is temporarily unavailable.');
        }
        $this->lock = @fopen($directory.'/'.$key.'.lock', 'c');
        abort_unless(is_resource($this->lock), 503, 'Reporting is temporarily unavailable.');
        if (! flock($this->lock, LOCK_EX | LOCK_NB)) {
            $this->release();
            abort(429, 'Another report is still being prepared. Wait for it to finish.');
        }
        $limitKey = 'reports:'.($export ? 'export:' : 'view:').$key;
        if (! RateLimiter::consume($limitKey, $export ? 3 : 12, 60)) {
            $this->release();
            abort(429, 'Too many report requests. Try again shortly.');
        }
        $this->memoryLimit = ini_get('memory_limit');
        $limit = $this->memoryLimit;
        $bytes = (int) $limit * match (strtolower(substr($limit, -1))) {
            'g' => 1073741824, 'm' => 1048576, 'k' => 1024, default => 1,
        };
        if ($bytes < 0 || $bytes > 134217728) ini_set('memory_limit', '128M');
        $this->timeLimit = (int) ini_get('max_execution_time');
        set_time_limit($this->timeLimit > 0 ? min(20, $this->timeLimit) : 20);
    }

    public function release(): void
    {
        if (is_resource($this->lock)) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
        }
        $this->lock = null;
        if ($this->memoryLimit !== null) ini_set('memory_limit', $this->memoryLimit);
        if ($this->timeLimit !== null) set_time_limit($this->timeLimit);
        $this->memoryLimit = null;
        $this->timeLimit = null;
    }

    public function __destruct()
    {
        $this->release();
    }
}
