<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $interfacePath = app_path('Contracts/Repositories');

        foreach (File::files($interfacePath) as $file) {
            $interface = 'App\\Contracts\\Repositories\\' .
                $file->getFilenameWithoutExtension();

            if (!str_ends_with($interface, 'RepositoryInterface')) {
                continue;
            }

            $repositoryName = str_replace(
                'RepositoryInterface',
                'Repository',
                $file->getFilenameWithoutExtension(),
            );

            $repository = 'App\\Repositories\\' . $repositoryName;

            if (class_exists($repository)) {
                $this->app->bind($interface, $repository);
            }
        }
    }

    public function boot(): void
    {
        //
    }
}
