<?php

namespace App\Providers;

use App\Http\Controllers\TestSystemController;
use App\Models\Setting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Schlanke, zum Design passende Seitennavigation für alle Listen
        // Slim pagination matching the design for all lists
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // Feldfehler nach Standard 03: @invalid('url') im Eingabefeld, @fieldError('url')
        // darunter; das zweite Argument hält gleiche Felder zweier Formulare auseinander
        // Field errors per standard 03: @invalid('url') inside the input, @fieldError('url')
        // below it; the second argument keeps equal fields of two forms apart
        Blade::directive('invalid', fn ($e) => "<?php echo \\App\\Support\\FieldError::attributes(\$errors, $e); ?>");
        Blade::directive('fieldError', fn ($e) => "<?php echo \\App\\Support\\FieldError::message(\$errors, $e); ?>");

        // Testsystem mit eingespieltem Produktionsstand: Der Demo-Modus aus der Compose-Datei
        // gilt nicht mehr. Sonst legte der nächste Start admin/admin über das Konto der
        // Produktion und mischte Beispieldaten hinein.
        // Test system holding a restored production state: demo mode from the Compose file
        // no longer applies. Otherwise the next start would put admin/admin over the
        // production account and mix in sample data.
        if (config('test.enabled') && config('demo.enabled') && Setting::get(TestSystemController::MARKER)) {
            config(['demo.enabled' => false, 'ldap.demo' => false]);
        }
    }
}
