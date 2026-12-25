<?php

namespace App\Services;

use App\Models\Service;
use App\Support\Questionnaires\Catalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Builds the per-service configuration questionnaire (PDF), packs it
 * into a ZIP archive and attaches the archive to the service.
 *
 * The ZIP attached here is exactly what ReceiptService sends as a
 * second attachment of the payment receipt e-mail, so a client who paid
 * for a service immediately receives the form describing what they must
 * answer for the service to be configured.
 */
class QuestionnaireService
{
    public function __construct(private Catalog $catalog) {}

    /** Relative path of the questionnaire ZIP on the local disk. */
    public function archivePath(Service $service): string
    {
        return 'service-archives/questionnaire-'.$service->id.'.zip';
    }

    /** Name of the PDF file inside the archive. */
    public function pdfName(Service $service): string
    {
        return 'questionnaire-'.$service->id.'-'.$this->slug($service).'.pdf';
    }

    /** Render the questionnaire to raw PDF bytes. */
    public function buildPdf(Service $service): string
    {
        $support = array_merge([
            'team' => 'NexaCore Support Team',
            'email' => 'nexacore.tech.support@gmail.com',
            'phone' => '+996 501 750 774',
        ], (array) config('payments.receipt.support', []));

        return Pdf::loadView('payments.questionnaire-pdf', [
            'service' => $service,
            'categoryTitle' => $service->category?->title,
            'sections' => $this->catalog->for($service),
            'logoUri' => app(ReceiptService::class)->logoUri(),
            'brand' => (string) config('payments.receipt.brand', 'NexaCore'),
            'support' => $support,
        ])->output();
    }

    /**
     * Generate the PDF, pack it into a ZIP and attach the archive to the
     * service. Archives produced by this generator are overwritten on
     * re-runs; a manually uploaded archive (any other file name) is
     * never touched.
     */
    public function generateFor(Service $service, bool $force = false): void
    {
        $current = (string) $service->zip_path;

        // Protect manual uploads: only overwrite our own generated files.
        if ($current !== '' && ! str_starts_with($current, 'service-archives/questionnaire-')) {
            if (! $force) {
                return;
            }
        }

        $disk = Storage::disk('local');
        $path = $this->archivePath($service);
        $pdfName = $this->pdfName($service);

        $disk->delete($path);

        $zip = new ZipArchive;
        $zip->open($disk->path($path), ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString($pdfName, $this->buildPdf($service));
        $zip->close();

        $service->forceFill([
            'zip_path' => $path,
            'zip_name' => basename($path),
        ])->save();
    }

    private function slug(Service $service): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($service->title)), '-');

        return $slug !== '' ? $slug : 'service';
    }
}
