<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'bss:backup';

    protected $description = 'Backup database BSS UINSA harian menggunakan mysqldump ke storage privat.';

    public function handle(): int
    {
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");

        if (! $cfg || ! in_array($cfg['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $this->error('Perintah bss:backup hanya mendukung driver mysql/mariadb.');

            return self::FAILURE;
        }

        $disk = config('bss.upload.disk', 'local');
        Storage::disk($disk)->makeDirectory('backups');

        $filename = sprintf('backups/bss_%s.sql', now()->format('Ymd_His'));
        $fullPath = Storage::disk($disk)->path($filename);

        $cmd = [
            'mysqldump',
            '--single-transaction',
            '--routines',
            '--triggers',
            '-h', (string) ($cfg['host'] ?? '127.0.0.1'),
            '-P', (string) ($cfg['port'] ?? 3306),
            '-u', (string) ($cfg['username'] ?? 'root'),
        ];

        $env = [];
        if (! empty($cfg['password'])) {
            $env['MYSQL_PWD'] = (string) $cfg['password'];
        }
        $cmd[] = (string) $cfg['database'];

        $process = new Process($cmd, null, $env);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('Backup gagal: '.$process->getErrorOutput());

            return self::FAILURE;
        }

        file_put_contents($fullPath, $process->getOutput());
        $this->info("Backup tersimpan di {$fullPath}");

        return self::SUCCESS;
    }
}
