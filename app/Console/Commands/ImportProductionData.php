<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportProductionData extends Command
{
    protected $signature = 'app:import-production
                            {dump? : Path to the SQL dump file (default: database/dumps/production.sql)}';

    protected $description = 'Import data from the old Symfony database dump into the new Laravel tables';

    private array $tableMap = [
        'Company'     => 'companies',
        'Location'    => 'locations',
        'customer'    => 'customers',
        'Invoice'     => 'invoices',
        'InvoiceLine' => 'invoice_lines',
        'Reminder'    => 'reminders',
        'Erase'       => 'erases',
    ];

    private array $skipColumns = [
        'customer' => ['old', 'old_location'],
    ];

    public function handle(): int
    {
        $dumpPath = $this->argument('dump') ?? base_path('database/dumps/production.sql');

        if (! file_exists($dumpPath)) {
            $this->components->error("File not found: {$dumpPath}");

            return self::FAILURE;
        }

        $this->components->info('Starting production data import');

        $tempDb = 'admintim_import_temp';

        // Step 1: Create temp DB and load dump
        if (! $this->loadIntoTempDb($dumpPath, $tempDb)) {
            return self::FAILURE;
        }

        // Step 2: Migrate data table by table
        $this->migrateData($tempDb);

        // Step 3: Cleanup
        $this->components->task('Cleaning up temporary database', function () use ($tempDb) {
            DB::unprepared("DROP DATABASE IF EXISTS `{$tempDb}`");

            return true;
        });

        $this->newLine();
        $this->components->info('Import completed!');
        $this->showStats();

        return self::SUCCESS;
    }

    private function loadIntoTempDb(string $dumpPath, string $tempDb): bool
    {
        $success = true;

        $this->components->task('Creating temporary database', function () use ($tempDb) {
            DB::unprepared("DROP DATABASE IF EXISTS `{$tempDb}`");
            DB::unprepared("CREATE DATABASE `{$tempDb}`");

            return true;
        });

        $this->components->task('Loading dump into temporary database', function () use ($dumpPath, $tempDb, &$success) {
            $sql = file_get_contents($dumpPath);

            // Remove MariaDB sandbox mode line
            $sql = preg_replace('/^\/\*!999999.*?\*\/\s*\n/m', '', $sql);

            // Switch to temp DB, execute dump, switch back
            $currentDb = config('database.connections.'.config('database.default').'.database');

            try {
                DB::unprepared("USE `{$tempDb}`");
                DB::unprepared($sql);
                DB::unprepared("USE `{$currentDb}`");
            } catch (\Exception $e) {
                DB::unprepared("USE `{$currentDb}`");
                $this->error($e->getMessage());
                $success = false;

                return false;
            }

            return true;
        });

        return $success;
    }

    /** Date/datetime columns that may contain 0000-00-00 values */
    private array $dateColumns = [
        'invoices' => ['term', 'paiement'],
    ];

    private function migrateData(string $tempDb): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement("SET SESSION sql_mode=''");

        foreach ($this->tableMap as $oldTable => $newTable) {
            $this->components->task("Migrating {$oldTable} → {$newTable}", function () use ($oldTable, $newTable, $tempDb) {
                $tables = DB::select("SHOW TABLES FROM `{$tempDb}` LIKE '{$oldTable}'");
                if (empty($tables)) {
                    return false;
                }

                $oldColumns = collect(DB::select("SHOW COLUMNS FROM `{$tempDb}`.`{$oldTable}`"))
                    ->pluck('Field')
                    ->toArray();

                $newColumns = Schema::getColumnListing($newTable);

                $skip = $this->skipColumns[$oldTable] ?? [];

                $commonColumns = array_values(array_filter($oldColumns, fn ($col) => in_array($col, $newColumns) && ! in_array($col, $skip)));

                if (empty($commonColumns)) {
                    return false;
                }

                // Build SELECT with NULLIF for date columns containing 0000-00-00
                $dateCols = $this->dateColumns[$newTable] ?? [];
                $selectParts = array_map(function ($c) use ($dateCols) {
                    if (in_array($c, $dateCols)) {
                        return "NULLIF(`{$c}`, '0000-00-00') AS `{$c}`";
                    }

                    return "`{$c}`";
                }, $commonColumns);

                $columnList = implode(', ', array_map(fn ($c) => "`{$c}`", $commonColumns));
                $selectList = implode(', ', $selectParts);

                DB::table($newTable)->truncate();
                DB::statement("INSERT INTO `{$newTable}` ({$columnList}) SELECT {$selectList} FROM `{$tempDb}`.`{$oldTable}`");

                return true;
            });
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function showStats(): void
    {
        $stats = collect($this->tableMap)->map(function ($newTable) {
            try {
                return [$newTable, number_format(DB::table($newTable)->count())];
            } catch (\Exception) {
                return [$newTable, 'Error'];
            }
        })->values()->toArray();

        $this->newLine();
        $this->table(['Table', 'Records'], $stats);
    }
}
