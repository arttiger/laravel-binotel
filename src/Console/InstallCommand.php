<?php

declare(strict_types=1);

namespace Binotel\Laravel\Console;

use Illuminate\Console\Command;

final class InstallCommand extends Command
{
    protected $signature = 'binotel:install
        {--force : Overwrite published files if they exist}
        {--migrations : Also publish migrations}
        {--js : Also publish the WebSocket JS client}
        {--assets : Also publish public assets (ring sound)}';

    protected $description = 'Publish Binotel package config (and optionally migrations / JS client)';

    public function handle(): int
    {
        $this->components->info('Publishing Binotel config...');

        $this->call('vendor:publish', [
            '--tag'   => 'binotel-config',
            '--force' => (bool) $this->option('force'),
        ]);

        if ($this->option('migrations')) {
            $this->components->info('Publishing Binotel migrations...');
            $this->call('vendor:publish', [
                '--tag'   => 'binotel-migrations',
                '--force' => (bool) $this->option('force'),
            ]);
        }

        if ($this->option('js')) {
            $this->components->info('Publishing Binotel WebSocket JS client...');
            $this->call('vendor:publish', [
                '--tag'   => 'binotel-js',
                '--force' => (bool) $this->option('force'),
            ]);
        }

        if ($this->option('assets')) {
            $this->components->info('Publishing Binotel public assets...');
            $this->call('vendor:publish', [
                '--tag'   => 'binotel-assets',
                '--force' => (bool) $this->option('force'),
            ]);
        }

        $this->components->success('Binotel package installed.');

        return self::SUCCESS;
    }
}
