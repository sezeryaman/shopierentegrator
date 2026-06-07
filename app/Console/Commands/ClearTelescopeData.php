<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearTelescopeData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telescope:clear {--force : Force the operation without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear all Telescope data from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!$this->option('force')) {
            if (!$this->confirm('Are you sure you want to clear all Telescope data? This action cannot be undone.')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->info('Clearing Telescope data...');

        try {
            // Temporarily disable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');

            // Clear telescope_entries_tags table first (child table)
            if (DB::getSchemaBuilder()->hasTable('telescope_entries_tags')) {
                $tagsCount = DB::table('telescope_entries_tags')->count();
                DB::table('telescope_entries_tags')->truncate();
                $this->info("Cleared {$tagsCount} entries from telescope_entries_tags table.");
            }

            // Clear telescope_monitoring table if it exists
            if (DB::getSchemaBuilder()->hasTable('telescope_monitoring')) {
                $monitoringCount = DB::table('telescope_monitoring')->count();
                DB::table('telescope_monitoring')->truncate();
                $this->info("Cleared {$monitoringCount} entries from telescope_monitoring table.");
            }

            // Clear telescope_entries table (parent table)
            $entriesCount = DB::table('telescope_entries')->count();
            DB::table('telescope_entries')->truncate();
            $this->info("Cleared {$entriesCount} entries from telescope_entries table.");

            // Re-enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');

            $this->info('Telescope data cleared successfully!');
            return 0;

        } catch (\Exception $e) {
            // Re-enable foreign key checks in case of error
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            $this->error('Error clearing Telescope data: ' . $e->getMessage());
            return 1;
        }
    }
} 