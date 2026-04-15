<?php

namespace App\Services\Google;

use App\Models\Company;
use App\Services\Document\CompanyDocumentUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class DriveCompanyDocumentImporter
{
    public function __construct(
        protected DriveService $drive,
        protected CompanyDocumentUploader $uploader,
    ) {}

    public function importPdf(string $driveFileId, string $fileName): bool
    {
        $fileNameUpper = Str::upper($fileName);

        // 1️⃣ Detectar tipo por nombre
        $type = null;

        if (Str::contains($fileNameUpper, ['32D', 'OPINION'])) {
            $type = '32d';
        }

        if (Str::contains($fileNameUpper, ['RFC', 'CSF', 'CONSTANCIA'])) {
            $type = 'csf';
        }

        if (!$type) {
            logger()->info("Drive import skipped: not CSF/32D → {$fileName}");
            return false;
        }

        try {
            // 2️⃣ Descargar archivo
            $tmpPath = storage_path("app/tmp/{$driveFileId}.pdf");
            file_put_contents($tmpPath, $this->drive->download($driveFileId));

            // 3️⃣ Leer datos SAT del PDF
            $data = pre_read_sat_document($tmpPath, $type);

            if (!$data) {
                logger()->warning("Drive import skipped: extractor returned null → {$fileName}");
                return false;
            }

            if (empty($data['rfc'])) {
                logger()->warning("Drive import skipped: RFC not found in PDF → {$fileName}");
                return false;
            }

            $rfc = $data['rfc'];

            // 4️⃣ Buscar empresa
            $company = Company::where('rfc', $rfc)->first();

            if (!$company) {
                logger()->warning("Drive import skipped: company not found for RFC {$rfc} → {$fileName}");
                return false;
            }

            // 5️⃣ Crear UploadedFile fake
            $uploadedFile = new UploadedFile(
                $tmpPath,
                $fileName,
                'application/pdf',
                null,
                true
            );

            // 6️⃣ Subir documento usando pipeline real
            $this->uploader->upload($company, $uploadedFile, $type);

            logger()->info("Drive import SUCCESS → {$fileName} ({$rfc})");

            return true;

        } catch (\Throwable $e) {
            logger()->error("Drive import ERROR → {$fileName} → ".$e->getMessage());
            return false;
        }
    }
}
