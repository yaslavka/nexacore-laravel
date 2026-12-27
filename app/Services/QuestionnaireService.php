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
 * The archive is named after the PAID SERVICE with a document version,
 * e.g. "SaaS Services v1.0.zip" - that exact file travels as the second
 * attachment of the payment receipt e-mail. Version starts at v1.0 and
 * grows (+0.1) on every regeneration, so a client can tell which
 * questionnaire revision they received.
 *
 * On-disk name keeps the service id prefix for uniqueness
 * (2-1-saas-services-v1-0.zip); the e-mail attachment uses the pretty
 * name (zip_name). Manually uploaded archives are never overwritten.
 */
class QuestionnaireService
{
    public function __construct(private Catalog $catalog) {}

    /** Pretty document name, e.g. "SaaS Services v1.0". */
    public function documentName(Service $service): string
    {
        return $this->prettyTitle($service).' v'.$this->nextVersion($service);
    }

    /** Name of the PDF file inside the archive. */
    public function pdfName(Service $service): string
    {
        return $this->documentName($service).'.pdf';
    }

    /** Relative path of the questionnaire ZIP on the local disk. */
    public function archivePath(Service $service): string
    {
        return 'service-archives/'.$service->id.'-'
            .$this->fileSlug($service->title).'-v'
            .str_replace('.', '-', $this->nextVersion($service)).'.zip';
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
            'documentName' => $this->documentName($service),
        ])->output();
    }

    /**
     * Generate the PDF, pack it into a ZIP and attach the archive to the
     * service. Archives produced by this generator are replaced (with the
     * next version); a manually uploaded archive (a file not named by the
     * generator) is never touched unless --force.
     */
    public function generateFor(Service $service, bool $force = false): void
    {
        $current = (string) $service->zip_path;
        $isOurs = $current === ''
            || str_starts_with($current, 'service-archives/'.$service->id.'-')
            || str_starts_with($current, 'service-archives/questionnaire-'); // legacy naming

        if (! $isOurs && ! $force) {
            return;
        }

        $disk = Storage::disk('local');
        $path = $this->archivePath($service);
        $archivePath = $disk->path($path);

        // Fresh servers may not have the directory yet; ZipArchive would
        // otherwise fail with "Failure to create temporary file".
        if (! is_dir(dirname($archivePath))) {
            mkdir(dirname($archivePath), 0755, true);
        }

        // Replace the previous revision (old naming scheme included).
        if ($current !== '' && $current !== $path) {
            $disk->delete($current);
        }

        $zip = new ZipArchive;
        $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString($this->pdfName($service), $this->buildPdf($service));
        $zip->close();

        $service->forceFill([
            'zip_path' => $path,
            // "SaaS Services v1.0.zip" - used verbatim as the attachment name.
            'zip_name' => $this->prettyTitle($service).' v'.$this->nextVersion($service).'.zip',
        ])->save();
    }

    /** Client-visible service title (slashes are unsafe in file names). */
    private function prettyTitle(Service $service): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', (string) $service->title));

        return preg_replace('/\s*\/\s*/u', ' - ', $title);
    }

    /**
     * Next document version: read the current one from the attached
     * archive name and grow the minor part (v1.0 -> v1.1).
     */
    private function nextVersion(Service $service): string
    {
        if (preg_match('/v(\d+)\.(\d+)\.zip$/iu', (string) $service->zip_name, $matches)) {
            return $matches[1].'.'.((int) $matches[2] + 1);
        }

        return '1.0';
    }

    /** File-system-safe form of the title (unicode letters kept). */
    private function fileSlug(string $title): string
    {
        $slug = trim((string) preg_replace('/[^\pL\pN]+/u', '-', mb_strtolower($title)), '-');

        return mb_substr($slug, 0, 60);
    }
}
