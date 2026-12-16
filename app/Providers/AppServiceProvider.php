<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Disk untuk foto unggahan. Bisa diarahkan ke volume Storage lewat UPLOADS_PATH.
        config(['filesystems.disks.uploads' => [
            'driver' => 'local',
            'root' => config('lokastudio.uploads_path') ?: storage_path('app/uploads'),
            'throw' => false,
            'visibility' => 'private',
        ]]);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Blade::directive('rp', fn ($expression) => "<?php echo \\App\\Support\\Fmt::rp($expression); ?>");
    }
}
