<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Services\QuestionnaireService;
use Illuminate\Console\Command;

/**
 * Generates the configuration questionnaire PDF for every catalog
 * service, packs it into a ZIP archive and attaches the archive to the
 * service (zip_path/zip_name). The archive is then delivered
 * automatically together with the payment receipt e-mail.
 *
 *   php artisan services:generate-questionnaires
 *   php artisan services:generate-questionnaires --service=2-1
 */
class GenerateQuestionnairesCommand extends Command
{
    protected $signature = 'services:generate-questionnaires
        {--service= : Generate for one service id only}
        {--force : Overwrite even manually uploaded archives}';

    protected $description = 'Build the per-service questionnaire PDF, pack it into a ZIP and attach it to the service';

    public function handle(QuestionnaireService $questionnaires): int
    {
        $services = Service::query()->orderBy('sort_order')->orderBy('id')->get();

        if (($only = trim((string) $this->option('service'))) !== '') {
            $services = $services->filter(fn (Service $service) => $service->id === $only);

            if ($services->isEmpty()) {
                $this->error("Service [{$only}] not found.");

                return self::FAILURE;
            }
        }

        $skipped = 0;
        $bar = $this->output->createProgressBar($services->count());
        $bar->start();

        foreach ($services as $service) {
            $before = (string) $service->zip_path;
            $questionnaires->generateFor($service, (bool) $this->option('force'));

            if ($before !== '' && $before === $service->refresh()->zip_path && ! str_starts_with($before, 'service-archives/questionnaire-')) {
                $skipped++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Questionnaire archives generated for {$services->count()} services ({$skipped} manual archives kept).");
        $this->line('Archives live in storage/app/private/service-archives/ and are attached to payment receipts automatically.');

        return self::SUCCESS;
    }
}
