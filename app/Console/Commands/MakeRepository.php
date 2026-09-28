<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeRepository extends Command
{
    protected $signature = 'make:repository
                            {name : The name of the repository}
                            {--model= : The model related to the repository}';

    protected $description = 'Create a repository interface and repository class';

    public function handle(): int
    {
        $name = Str::studly($this->argument('name'));

        // If --model is not provided, use the repository name
        $model = Str::studly($this->option('model') ?: $name);

        $interfaceName = "{$name}RepositoryInterface";
        $repositoryName = "{$name}Repository";

        $interfacePath = app_path(
            "Contracts/Repositories/{$interfaceName}.php",
        );

        $repositoryPath = app_path(
            "Repositories/{$repositoryName}.php",
        );

        File::ensureDirectoryExists(dirname($interfacePath));
        File::ensureDirectoryExists(dirname($repositoryPath));

        if (File::exists($interfacePath)) {
            $this->components->error(
                "{$interfaceName} already exists.",
            );

            return self::FAILURE;
        }

        if (File::exists($repositoryPath)) {
            $this->components->error(
                "{$repositoryName} already exists.",
            );

            return self::FAILURE;
        }

        /*
         * Repository Contract
         */
        $interface = <<<PHP
<?php

namespace App\\Contracts\\Repositories;

interface {$interfaceName}
{
    //
}

PHP;

        /*
         * Repository
         */
        $repository = <<<PHP
<?php

namespace App\\Repositories;

use App\\Contracts\\Repositories\\{$interfaceName};
use App\\Models\\{$model};

class {$repositoryName} implements {$interfaceName}
{
    protected {$model} \$model;

    public function __construct({$model} \$model)
    {
        \$this->model = \$model;
    }

    public function getModel(): {$model}
    {
        return \$this->model;
    }
}

PHP;

        File::put($interfacePath, $interface);
        File::put($repositoryPath, $repository);

        $this->components->info(
            "Repository contract [app/Contracts/Repositories/{$interfaceName}.php] created successfully.",
        );

        $this->components->info(
            "Repository [app/Repositories/{$repositoryName}.php] created successfully.",
        );

        return self::SUCCESS;
    }
}
