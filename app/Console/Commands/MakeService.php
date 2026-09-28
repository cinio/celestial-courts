<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeService extends Command
{
    protected $signature = 'make:service {name}';

    protected $description = 'Create a service class';

    public function handle(): int
    {
        $name = Str::studly($this->argument('name'));

        $path = app_path("Services/{$name}Service.php");

        File::ensureDirectoryExists(app_path('Services'));

        if (File::exists($path)) {
            $this->components->error(
                "{$name}Service already exists.",
            );

            return self::FAILURE;
        }

        $content = <<<PHP
<?php

namespace App\\Services;

class {$name}Service
{
    //
}

PHP;

        File::put($path, $content);

        $this->components->info(
            "Service [app/Services/{$name}Service.php] created successfully.",
        );

        return self::SUCCESS;
    }
}
