
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use App\Models\SourceFile;
use App\Notifications\UserNotification;
use Carbon\Carbon;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->call(function () {
            $tanggalPengingat = now('Asia/Jakarta')
                ->addDays(14)
                ->toDateString();

            $files = SourceFile::with(['user', 'jenisFile'])
                ->whereIn('jenis_file_id', [5, 6, 7])
                ->whereDate('selesai', $tanggalPengingat)
                ->get();

            foreach ($files as $file) {
                if (!$file->user || !$file->selesai) {
                    continue;
                }

                $tanggalBerakhir = Carbon::parse($file->selesai);

                $sudahDikirim = $file->user->notifications()
                    ->where('type', UserNotification::class)
                    ->whereRaw(
                        "JSON_UNQUOTE(JSON_EXTRACT(data, '$.source_file_id')) = ?",
                        [(string) $file->id]
                    )
                    ->whereRaw(
                        "JSON_UNQUOTE(JSON_EXTRACT(data, '$.expiry_date')) = ?",
                        [$tanggalBerakhir->toDateString()]
                    )
                    ->exists();

                if ($sudahDikirim) {
                    continue;
                }

                $jenisFile = $file->jenisFile->name ?? 'Sertifikat';

                $message = "Masa berlaku {$jenisFile} Anda akan berakhir pada "
                    . $tanggalBerakhir->format('d-m-Y')
                    . ". Silakan lakukan perpanjangan.";

                $file->user->notify(
                    new UserNotification(
                        $message,
                        '/profile',
                        [
                            'source_file_id' => $file->id,
                            'expiry_date' => $tanggalBerakhir->toDateString(),
                        ]
                    )
                );
            }
        })
            ->daily()
            ->timezone('Asia/Jakarta')
            ->name('pengingat-masa-berlaku-sertifikat')
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
