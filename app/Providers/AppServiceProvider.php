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
        $configuredPath = config('lokastudio.uploads_path');
        $envPath = $_ENV['UPLOADS_PATH'] ?? getenv('UPLOADS_PATH') ?: null;
        $rawRoot = trim((string) ($configuredPath ?: $envPath ?: storage_path('app/uploads')));
        $root = $rawRoot !== '' ? rtrim($rawRoot, '/\\') : storage_path('app/uploads');

        config(['filesystems.disks.uploads' => [
            'driver' => 'local',
            'root' => $root,
            'throw' => true,
            'visibility' => 'private',
        ]]);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Blade::directive('rp', fn ($expression) => "<?php echo \\App\\Support\\Fmt::rp($expression); ?>");
    }
}