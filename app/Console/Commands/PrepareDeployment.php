<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PrepareDeployment extends Command
{
    protected $signature = 'mang-takyu:prepare-deployment';

    protected $description = 'Serialize database migrations and Manager setup across container starts';

    public function handle(): int
    {
        $connection = DB::connection();
        $lockName = 'mang-takyu-deploy-'.substr(sha1($connection->getDatabaseName()), 0, 32);
        $acquired = $connection->selectOne('SELECT GET_LOCK(?, 300) AS acquired', [$lockName]);

        if ((int) ($acquired->acquired ?? 0) !== 1) {
            throw new RuntimeException('Could not acquire the deployment database lock.');
        }

        try {
            $migrationResult = $this->call('migrate', ['--force' => true]);

            if ($migrationResult !== self::SUCCESS) {
                return $migrationResult;
            }

            return $this->call('mang-takyu:bootstrap-manager');
        } finally {
            $connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
        }
    }
}
