<?php

namespace App\Console\Commands;

use App\Models\Document;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;

class Update32D extends Command implements ShouldQueue
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:32d:scan {--missing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan 32D documents, extract data and update DB';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $documents = Document::with(['company'])->where('type', '32d')->cursor();

        if ($this->option('missing')) {
            $documents = Document::where('type', '32d')
                ->whereNotIn('id', function ($query) {
                    $query->select('document_id')->from('opinions');
                })
                ->cursor();
        }

        $totalDocuments = $documents->count();
        $totalFailed = 0;

        $paddingLength = strlen((string) $totalDocuments);
        $index = 1;

        $this->info("Total documents to process: $totalDocuments");

        foreach ($documents as $document) {
            $paddedIndex = str_pad($index, $paddingLength, '0', STR_PAD_LEFT);

            $this->info("[$paddedIndex/$totalDocuments] Extracting 32D data from {$document->company->rfc}: {$document->file_path}");
            try {
                upload_32d($document);

                $this->info("[$paddedIndex/$totalDocuments] DONE");
            } catch (Exception $e) {
                $this->error("[$paddedIndex/$totalDocuments] Error while reading 32D from {$document->company->name}: {$document->file_path}");
                $this->error("[$paddedIndex/$totalDocuments] {$e->getMessage()}");
                $totalFailed++;
            }

            $index++;
        }

        $this->info("Total documents processed: $totalDocuments | Total failed: $totalFailed");
    }
}
