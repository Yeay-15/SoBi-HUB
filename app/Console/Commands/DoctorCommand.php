<?php

namespace App\Console\Commands;

use App\Services\DoctorService;
use Illuminate\Console\Command;

class DoctorCommand extends Command
{
    protected $signature = 'sobihub:doctor';

    protected $description = 'Periksa kesiapan lingkungan (ekstensi, paket, batas unggah, cache, kredensial, penyimpanan, Vite)';

    public function handle(DoctorService $doctor): int
    {
        $icon = ['ok' => '✔', 'warn' => '!', 'fail' => '✘'];
        $checks = $doctor->run();

        $this->table(['', 'Pemeriksaan', 'Keterangan'], array_map(
            fn ($c) => [$icon[$c['status']], $c['label'], $c['detail']], $checks
        ));

        $count = fn (string $s) => count(array_filter($checks, fn ($c) => $c['status'] === $s));
        $this->line(sprintf('Hasil: %d baik, %d peringatan, %d gagal. (Lingkungan: %s)', $count('ok'), $count('warn'), $count('fail'), config('app.env')));

        if ($count('fail') > 0) {
            $this->error('Ada pemeriksaan yang gagal - perbaiki sebelum dipakai.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
