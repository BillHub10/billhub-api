<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\OCR\OCRRequest;
use App\Http\Requests\API\V1\OCR\Opinion32DRequest;
use App\Http\Requests\API\V1\OCR\TaxSituationCertificateRequest;
use App\Support\DynamicFiller;
use App\Support\SAT\Document\Extractor\DocumentExtractor;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use MetoLabs\TextExtractor\TextExtractor;

class OCRController extends Controller
{
    /**
     * Extract data from 32D.
     *
     * @param Opinion32DRequest $request
     * @return JsonResource
     */
    public function opinion32d(Opinion32DRequest $request): JsonResource
    {
        $pdf = $request->file('file');

        $ext = $pdf->getClientOriginalExtension();
        $tmpPdf = uniqid('ocr_', true) . '.' . $ext;

        $path = storage_path('app/public/' . Storage::disk('public')->putFileAs('ocr/csf', $pdf, $tmpPdf));

        $data = DocumentExtractor::make($path)->opinion32d()->extract();

        unlink($path);

        return new JsonResource(new DynamicFiller($data->toArray()));
    }

    /**
     * Extract data from CSF.
     *
     * @param TaxSituationCertificateRequest $request
     * @return JsonResource
     */
    public function csf(TaxSituationCertificateRequest $request): JsonResource
    {
        $pdf = $request->file('file');

        $ext = $pdf->getClientOriginalExtension();
        $tmpPdf = uniqid('ocr_', true) . '.' . $ext;

        $path = storage_path('app/public/' . Storage::disk('public')->putFileAs('ocr/csf', $pdf, $tmpPdf));

        $data = DocumentExtractor::make($path)->csf()->extract();

        unlink($path);

        return new JsonResource(new DynamicFiller($data->toArray()));
    }

    /**
     * Extract.
     *
     * @param OCRRequest $request
     * @return string
     * @throws Exception
     */
    public function extract(OCRRequest $request): string
    {
        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension();

        return response()->json([
            'data' => TextExtractor::from($file, $ext),
        ]);
    }

    /**
     * Validate document.
     *
     * @param OCRRequest $request
     * @return JsonResponse
     */
    public function validate(OCRRequest $request): JsonResponse
    {
        return $this->ok();
    }
}
