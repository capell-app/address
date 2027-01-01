<?php

declare(strict_types=1);

use Capell\Core\Support\Migration\MigrationFilesystemInterface;
use Capell\Tests\Fixtures\FakeMigrationFileManager;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Illuminate\Database\Migrations\Migrator;

afterEach(function (): void {
    Mockery::close();
});

// Outcome: an install makes the address tables and adds no migration file to the site's own folder
it('runs the migrations on install and copies no migration file into the site', function (): void {
    $fakeFileManager = new FakeMigrationFileManager([
        'fileExists' => [],
        'isDir' => [],
    ]);
    $fakeMigrationAssistant = Mockery::mock(Migrator::class);
    $fakeDispatcher = Mockery::mock(Dispatcher::class);
    test()->instance(
        MigrateCommand::class,
        Mockery::mock(new MigrateCommand($fakeMigrationAssistant, $fakeDispatcher))
            ->makePartial()
            ->shouldReceive('run')->once()->andReturn(0)->getMock(),
    );
    // If Filament AssetsCommand is not available, skip this mock
    if (class_exists('Filament\\Commands\\AssetsCommand')) {
        test()->instance(
            'Filament\\Commands\\AssetsCommand',
            Mockery::mock('Filament\\Commands\\AssetsCommand', [])->makePartial()
                ->shouldReceive('run')->once()->andReturn(0)->getMock(),
        );
    }

    app()->instance(MigrationFilesystemInterface::class, $fakeFileManager);

    $this->artisan('capell:address-install')->assertExitCode(0);

    expect(collect($fakeFileManager->calls)->contains(
        fn (array $call): bool => $call[0] === 'copy',
    ))->toBeFalse();

    // Assert migrations directory was checked
    expect(collect($fakeFileManager->calls)->contains(
        fn (array $call): bool => $call[0] === 'isDir' && str_contains((string) $call[1], 'database/migrations'),
    ))->toBeTrue();

    // Assert makeDir was not called (no directory creation)
    expect(collect($fakeFileManager->calls)->contains(
        fn (array $call): bool => $call[0] === 'makeDir',
    ))->toBeFalse();
});
