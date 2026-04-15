<?php

namespace App\Jobs;

use App\Services\Google\DriveService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class ProcessDriveZip
{
    use Dispatchable;

    public function __construct(
        protected string $fileId,
        protected string $fileName,
        protected string $parentFolderId
    ) {}

    public function handle(DriveService $drive): void
    {
        echo "\n🔍 PROCESANDO ZIP: {$this->fileName}\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

        $tmpDir = storage_path('app/tmp');

        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
            echo "📁 Creado directorio temporal: {$tmpDir}\n";
        }

        $zipPath = $tmpDir.'/'.$this->fileName;
        $extractPath = $tmpDir.'/unzipped_'.uniqid();

        try {
            /*
            |--------------------------------------------------------------------------
            | 1. Descargar ZIP
            |--------------------------------------------------------------------------
            */
            echo "📥 Descargando ZIP desde Drive...\n";

            $content = $drive->readFile($this->fileId);
            file_put_contents($zipPath, $content);

            echo "✅ ZIP descargado: ".round(filesize($zipPath) / 1024, 2)." KB\n";

            /*
            |--------------------------------------------------------------------------
            | 2. Abrir ZIP
            |--------------------------------------------------------------------------
            */
            echo "📦 Abriendo archivo ZIP...\n";

            $zip = new ZipArchive;

            if ($zip->open($zipPath) !== true) {
                throw new \Exception("No se puede abrir el ZIP");
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Extraer ZIP
            |--------------------------------------------------------------------------
            */
            echo "📂 Extrayendo archivos...\n";

            mkdir($extractPath, 0775, true);

            $zip->extractTo($extractPath);
            $zip->close();

            echo "✅ ZIP extraído correctamente\n";

            /*
            |--------------------------------------------------------------------------
            | 4. Obtener archivos
            |--------------------------------------------------------------------------
            */
            $archivos = $this->getFilesRecursively($extractPath);

            echo "📋 Archivos encontrados: ".count($archivos)."\n";

            /*
            |--------------------------------------------------------------------------
            | 5. Subir archivos
            |--------------------------------------------------------------------------
            */
            $subidos = 0;
            $existentes = 0;
            $fallidos = 0;

            foreach ($archivos as $file) {

                $fileName = basename($file);

                echo "  ⬆️  Procesando: {$fileName}... ";

                try {

                    /*
                    |--------------------------------------------------------------------------
                    | Verificar si ya existe
                    |--------------------------------------------------------------------------
                    */
                    if ($drive->fileExistsInFolder($this->parentFolderId, $fileName)) {
                        echo "⏭️  YA EXISTE (omitido)\n";
                        $existentes++;
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Subir archivo
                    |--------------------------------------------------------------------------
                    */
                    $drive->uploadFile(
                        $this->parentFolderId,
                        $fileName,
                        $file
                    );

                    echo "✅ SUBIDO\n";
                    $subidos++;

                } catch (\Throwable $e) {

                    echo "❌ ERROR: ".$e->getMessage()."\n";

                    Log::error("Drive upload error", [
                        'file' => $fileName,
                        'error' => $e->getMessage()
                    ]);

                    $fallidos++;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 6. Eliminar ZIP original si todo salió bien
            |--------------------------------------------------------------------------
            */
            if ($fallidos === 0) {

                echo "🗑️  Eliminando ZIP original de Drive...\n";

                $drive->deleteFile($this->fileId);

                echo "✅ ZIP eliminado\n";

            } else {

                echo "⚠️  No se eliminó el ZIP porque hubo {$fallidos} archivo(s) fallido(s)\n";
            }

            /*
            |--------------------------------------------------------------------------
            | Resumen
            |--------------------------------------------------------------------------
            */
            echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
            echo "📊 RESUMEN:\n";
            echo "  📦 Archivos en ZIP: ".count($archivos)."\n";
            echo "  ⬆️  Subidos: {$subidos}\n";
            echo "  ⏭️  Ya existentes: {$existentes}\n";
            echo "  ❌ Fallidos: {$fallidos}\n";
            echo "✅ PROCESO COMPLETADO: {$this->fileName}\n\n";

        } catch (\Throwable $e) {

            echo "❌ ERROR: ".$e->getMessage()."\n";

            Log::error("ZIP ERROR → {$this->fileName} → ".$e->getMessage());

            throw $e;

        } finally {

            /*
            |--------------------------------------------------------------------------
            | Limpiar temporales
            |--------------------------------------------------------------------------
            */
            $this->cleanupDirectory($extractPath);

            if (file_exists($zipPath)) {
                unlink($zipPath);
                echo "🧹 ZIP temporal eliminado\n";
            }

            echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        }
    }

    /**
     * Obtiene todos los archivos recursivamente
     */
    private function getFilesRecursively(string $dir): array
    {
        $files = [];
        $items = scandir($dir);

        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || $item === '__MACOSX') {
                continue;
            }

            $path = $dir . '/' . $item;

            if (is_dir($path)) {
                // Si es directorio, obtener archivos dentro
                $files = array_merge($files, $this->getFilesRecursively($path));
            } else {
                $files[] = $path;
            }
        }

        return $files;
    }

    /**
     * Limpia un directorio recursivamente
     */
    private function cleanupDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;

            if (is_dir($path)) {
                $this->cleanupDirectory($path);
                rmdir($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
        echo "🧹 Directorio temporal eliminado: {$dir}\n";
    }
}
