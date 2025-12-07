<?php

namespace App\Console\Commands;

use App\Services\UserActivityService;
use Illuminate\Console\Command;

class CleanOldUserActivities extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user-activities:clean {--days=90 : Número de días de actividades a mantener}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpia las actividades de usuario más antiguas que el número de días especificado';

    protected UserActivityService $userActivityService;

    public function __construct(UserActivityService $userActivityService)
    {
        parent::__construct();
        $this->userActivityService = $userActivityService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) $this->option('days');
        
        if ($days < 1) {
            $this->error('El número de días debe ser mayor a 0');
            return 1;
        }

        $this->info("Limpiando actividades de usuario más antiguas que {$days} días...");

        $deletedCount = $this->userActivityService->cleanOldActivities($days);

        if ($deletedCount > 0) {
            $this->info("✅ Se eliminaron {$deletedCount} actividades antiguas");
        } else {
            $this->info("ℹ️  No se encontraron actividades para eliminar");
        }

        return 0;
    }
}
