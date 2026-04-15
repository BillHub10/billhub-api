<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Area;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Client;
use App\Models\Company;
use App\Models\Document;
use App\Models\Opinion;
use App\Models\Status;
use App\Models\TaxSituationCertificate;
use App\Models\Template;
use App\Support\Data\Data;
use App\Support\PDF\Extractor\Csf;
use App\Support\PDF\Extractor\Opinion32D;
use App\Support\SAT\Document\Extractor\DocumentExtractor;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Random\RandomException;
use Spatie\PdfToText\Exceptions\PdfNotFound;

if (! function_exists('login_pipeline')) {

    /**
     * Fortify login pipeline.
     */
    function login_pipeline(LoginRequest $request): Pipeline
    {
        if (Fortify::$authenticateThroughCallback) {
            return (new Pipeline(app()))->send($request)->through(array_filter(
                call_user_func(Fortify::$authenticateThroughCallback, $request)
            ));
        }

        if (is_array(config('fortify.pipelines.login'))) {
            return (new Pipeline(app()))->send($request)->through(array_filter(
                config('fortify.pipelines.login')
            ));
        }

        return (new Pipeline(app()))->send($request)->through(array_filter([
            config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]));
    }

}

if (! function_exists('timestamp')) {
    /**
     * Timestamp.
     *
     * @return string
     */
    function timestamp(): string
    {
        [$microseconds, $seconds] = explode(' ', microtime());

        $milliseconds = round($microseconds * 1000);
        $currentTimestamp = intval($seconds * 1000) + $milliseconds;

        return substr(str_pad($currentTimestamp, 16, mt_rand(0, 999)), 0, 16);
    }
}

if (! function_exists('index_name')) {
    /**
     * Build index name.
     *
     * @param string $name
     * @return string
     */
    function index_name(string $name): string
    {
        return implode('_', array_filter([
            config('scout.prefix'),
            Str::snake(config('app.name')),
            $name,
            config('scout.suffix'),
        ]));
    }
}

if (! function_exists('get_class_from_file')) {
    /**
     * Get class.
     *
     * @param SplFileInfo $file
     * @param bool $basename
     * @return string
     */
    function get_class_from_file(SplFileInfo $file, bool $basename = false): string
    {
        // Convert the file path to a class name
        $path = $file->getRealPath();
        $class = str_replace([base_path() . '/', '.php'], '', $path);
        $class = str_replace('/', '\\', $class);

        $class = Str::replaceFirst('app\\', 'App\\', $class);

        return $basename ? class_basename($class) : $class;
    }
}

if (! function_exists('hash_file_contents')) {
    /**
     * Hash the contents of a file using the specified algorithm.
     *
     * @param string $filePath
     * @param string|null $algorithm
     * @param array $options
     * @return string|null
     */
    function hash_file_contents(string $filePath, ?string $algorithm = null, array $options = []): ?string
    {
        if (! file_exists($filePath) || ! is_readable($filePath)) {
            return null;
        }

        if (is_null($algorithm)) {
            $algorithm = config('hashing.files.driver');
        }

        if (! in_array($algorithm, hash_algos())) {
            throw new InvalidArgumentException("The hashing algorithm '{$algorithm}' is not supported.");
        }

        if ($algorithm === 'bcrypt') {
            return bcrypt(file_get_contents($filePath));
        }

        if ($algorithm === 'argon' || $algorithm === 'argon2id') {
            return Hash::make(file_get_contents($filePath), $options);
        }

        return hash_file($algorithm, $filePath);
    }
}


if (! function_exists('cancel_id')) {
    /**
     * Get the status id based on the bill type.
     */
    function cancel_id(): ?int
    {
        return Status::firstWhere('code', 'canceled')->id;
    }
}

if (! function_exists('microsip_database')) {

    function microsip_database(string $database, $path = null, string $separator = '\\'): string
    {
        $database = implode('.', [
            mb_strtoupper($database), // Database name
            'fdb', // Extension
        ]);

        $path = $path ?? config('database.connections.microsip.db_path');

        return implode(config('database.connections.microsip.separator') ?? $separator, [
            rtrim($path, '\\/'),
            $database,
        ]);
    }

}

if (! function_exists('template_fees')) {
    function template_fees(string|Template $template, string|Client $promoter)
    {
        $templateInstance = null;
        $promoterInstance = null;

        if ($template instanceof Template) {
            $templateInstance = $template;
            $template->load(['account.client.fees.commissionerAccount', 'fees.commissionerAccount']);
        }

        if (is_string($template)) {
            $templateInstance = Template::with(['account.client.fees', 'fees.commissionerAccount'])->find($template);
        }

        if ($promoter instanceof Client) {
            $promoterInstance = $promoter;
            $promoterInstance->load('fees.commissionerAccount');
        }

        if (is_string($promoter)) {
            $promoterInstance = Client::with('fees.commissionerAccount')->find($promoter);
        }

        return $templateInstance->fees->merge($promoterInstance->fees);
    }
}

if (!function_exists('generate_unique_id')) {
    /**
     * Generate a unique ID matching pattern: 3–5 uppercase letters + 2 digits.
     *
     * @param string $table Table name to check uniqueness
     * @param string $column Column name to check uniqueness
     * @param ?int $length
     * @return string
     * @throws RandomException
     */
    function generate_unique_id(string $table, string $column, ?int $length = null): string
    {
        do {
            $id = generate_patterned_id($length);
        } while (DB::table($table)->where($column, $id)->exists());

        return $id;
    }
}

if (!function_exists('generate_patterned_id')) {
    /**
     * Generate a random ID in the format: 3–6 uppercase letters + 2 digits.
     *
     * @param ?int $length
     * @return string
     * @throws RandomException
     */
    function generate_patterned_id(?int $length = null): string
    {
        $letterCount = $length === null ? random_int(3, 6) : $length - 2;
        $letters = '';
        $alphabet = range('A', 'Z');

        for ($i = 0; $i < $letterCount; $i++) {
            $letters .= $alphabet[array_rand($alphabet)];
        }

        $numbers = str_pad(random_int(0, 99), 2, '0', STR_PAD_LEFT);

        return $letters . $numbers;
    }
}

if (! function_exists('upload_payment_file')) {
    /**
     * Store uploaded payment file and return its metadata.
     *
     * @param Bill $bill
     * @param UploadedFile $file
     * @param string $type
     * @param string $trackingId
     * @param float $amount
     * @return BillPayment
     */
    function upload_payment_file(Bill $bill, UploadedFile $file, string $type, string $trackingId, float $amount): BillPayment
    {
        $fileExt = $file->getClientOriginalExtension();
        $fileName = Str::lower("$bill->id.$trackingId.$type.$fileExt");
        $filePath = $file->storeAs("payments/$bill->id", $fileName, 'public');

        // Generate a hash for the file content
        $fileHash = hash_file_contents($file->getRealPath());

        return $bill->payments()->updateOrCreate([
            'tracking_id' => Str::upper($trackingId),
        ], [
            'hash_driver' => config('hashing.files.driver'),
            'hash' => $fileHash,
            'type' => $type,
            'amount' => $amount,
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }
}

if (! function_exists('parse_spanish_date')) {
    /**
     * Convert a Spanish textual date like "30 de mayo de 2025 a las 14:47 horas" into a Carbon instance.
     *
     * @param string $dateString
     * @param string $timezone
     * @return Carbon|null
     */
    function parse_spanish_date(string $dateString, string $timezone = 'UTC'): ?Carbon
    {
        static $months = [
            'enero' => 1,
            'febrero' => 2,
            'marzo' => 3,
            'abril' => 4,
            'mayo' => 5,
            'junio' => 6,
            'julio' => 7,
            'agosto' => 8,
            'septiembre' => 9,
            'octubre' => 10,
            'noviembre' => 11,
            'diciembre' => 12,
        ];

        $pattern = '/^(\d{1,2})\s+de\s+([a-záéíóúñ]+)\s+de\s+(\d{4})(?:[^\d]*(\d{1,2}):(\d{2}))?/iu';

        if (preg_match($pattern, $dateString, $matches)) {
            $day = (int) $matches[1];
            $monthName = mb_strtolower($matches[2]);
            $year = (int) $matches[3];
            $hour = isset($matches[4]) ? (int) $matches[4] : 0;
            $minute = isset($matches[5]) ? (int) $matches[5] : 0;

            if (isset($months[$monthName])) {
                return Carbon::create($year, $months[$monthName], $day, $hour, $minute, 0, $timezone);
            }
        }

        return null;
    }
}

if (! function_exists('pre_read_sat_document')) {
    /**
     * Extract minimal SAT data before creating Document.
     * Used to detect company RFC from raw PDF.
     *
     * @param string $filePath
     * @param string $type  (32d|csf)
     * @return array|null
     */
    function pre_read_sat_document(string $filePath, string $type): ?array
    {
        try {
            $extractor = DocumentExtractor::make($filePath);

            $result = match ($type) {
                '32d' => $extractor->opinion32d()->extract(),
                'csf' => $extractor->csf()->extract(),
                default => null,
            };

            return $result?->data ?? null;

        } catch (Throwable $e) {
            logger()->warning('SAT pre-read failed: '.$e->getMessage());
            return null;
        }
    }
}

if (! function_exists('upload_32d')) {
    /**
     * Process and store extracted data from a 32-D opinion PDF.
     *
     * @param Company $company The company to associate with the extracted data.
     * @param Document $document The document that was uploaded.
     * @param string $filePath The storage path to the PDF file.
     * @return array|null The extracted data or null if extraction failed.
     *
     * @throws ValidationException|PdfNotFound If the extracted data is invalid.
     */
    function upload_32d(Document $document): ?array
    {
        $document->load('documentable.company');
        $filePath = $document->full_path;
        $opinion = DocumentExtractor::make($filePath)->opinion32d()->extract();

        if (! $opinion->data) {
            return null;
        }

        try {
            Opinion::updateOrCreate([
                'company_id' => $document->documentable->company->id,
                'document_id' => $document->id,
            ], $opinion->toArray());
        } catch (ValidationException $e) {
            $document->delete();
            throw $e;
        }

        return $opinion->toArray();
    }
}

if (! function_exists('upload_csf')) {
    /**
     * Process and store extracted data from a CSF (Tax Situation Certificate) PDF.
     *
     * @param Document $document The document that was uploaded.
     * @return array|null The extracted data or null if extraction failed.
     *
     * @throws ValidationException If the extracted data is invalid.
     */
    function upload_csf(Document $document): ?array
    {
        $document->load('documentable.company');
        $filePath = $document->full_path;
        $csf = DocumentExtractor::make($filePath)->csf()->extract();

        if (empty($csf->data)) {
            return null;
        }

        try {
            TaxSituationCertificate::updateOrCreate([
                'company_id' => $document->documentable->company->id,
                'document_id' => $document->id,
            ], $csf->toArray());
        } catch (ValidationException $e) {
            $document->delete();
            throw $e;
        }

        return $csf->toArray();
    }
}

if (! function_exists('generate_company_email')) {
    /**
     * Generate an email address.
     *
     * @param string $id
     * @return string
     */
    function generate_email(string $id): string
    {
        $url = config('app.url');
        $host = parse_url($url, PHP_URL_HOST);

        // Extract root domain
        $parts = explode('.', $host);
        $domain = $host;

        if (count($parts) >= 2) {
            $domain = implode('.', array_slice($parts, -2));
        }

        return implode('@', [$id, $domain]);
    }
}

/**
 * Parse a Spanish period string into a Carbon date.
 *
 * @param string $period
 * @param string $timezone
 * @return Carbon|null
 */
function parse_period(string $period, string $timezone = 'UTC'): ?Carbon
{
    $period = trim($period);
    $period = str_replace(['\n', "\n"], ' ', $period);
    $period = preg_replace('/\s+/', ' ', $period);

    if (! preg_match('/(\d{4})$/', $period, $yearMatch)) {
        return null;
    }
    $year = (int) $yearMatch[1];

    $months = [
        'enero' => 1,
        'febrero' => 2,
        'marzo' => 3,
        'abril' => 4,
        'mayo' => 5,
        'junio' => 6,
        'julio' => 7,
        'agosto' => 8,
        'septiembre' => 9,
        'octubre' => 10,
        'noviembre' => 11,
        'diciembre' => 12,
    ];

    $bimesters = [
        '1er bimestre' => 1,
        '2do bimestre' => 3,
        '3er bimestre' => 5,
        '4to bimestre' => 7,
        '5to bimestre' => 9,
        '6to bimestre' => 11,
    ];

    $periodLower = mb_strtolower($period);

    // Anual or Annual -> January 1
    if (str_contains($periodLower, 'anual')) {
        return Carbon::create($year, 1, 1, 0, 0, 0, $timezone);
    }

    // Check bimesters first
    foreach ($bimesters as $name => $month) {
        if (str_contains($periodLower, $name)) {
            return Carbon::create($year, $month, 1, 0, 0, 0, $timezone);
        }
    }

    // Check months
    foreach ($months as $name => $month) {
        if (str_contains($periodLower, $name)) {
            return Carbon::create($year, $month, 1, 0, 0, 0, $timezone);
        }
    }

    return null;
}

if (! function_exists('clean_utf8')) {
    /**
     * Normalize UTF-8.
     *
     * @param string|null $value
     * @return string|null
     */
    function clean_utf8(?string $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        // Collapse whitespace, trim, convert to clean UTF-8, remove control chars
        $value = trim(preg_replace('/\s+/', ' ', $value));
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        return preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
    }
}

if (! function_exists('clean_rfc')) {
    /**
     * Normalize RFC.
     *
     * @param string|null $value
     * @return string|null
     */
    function clean_rfc(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = preg_replace('/[\s\x00-\x1F\x7F\-]+/u', '', $value);
        $value = preg_replace('/[^A-ZÑ&0-9]/u', '', mb_strtoupper($value));
        return $value ?: null;
    }
}

if (!function_exists('path_info')) {
    /**
     * A wrapper for pathinfo() that normalizes Windows backslashes to slashes.
     *
     * @param  string  $path
     * @param  int|string|null  $options
     * @return mixed
     */
    function path_info(string $path, $options = null)
    {
        $normalizedPath = str_replace('\\', '/', $path);
        if ($options === null) {
            return pathinfo($normalizedPath);
        }
        return pathinfo($normalizedPath, $options);
    }
}

if (! function_exists('fuzzy_match')) {
    /**
     * Perform fuzzy matching between a lookup string and one or more candidates.
     *
     * @param string $lookup
     * @param string|array $candidates
     * @param int $threshold Minimum similarity percentage for fuzzy match.
     * @return string|null The best matching candidate or null if none found.
     */
    function fuzzy_match(string $lookup, string|array $candidates, int $threshold = 80): ?string
    {
        $normalizedLookup = normalize_text($lookup);

        $candidates = is_array($candidates) ? $candidates : [$candidates];

        $bestMatch = null;
        $bestScore = 0;

        foreach ($candidates as $candidate => $index) {
            $normalizedCandidate = normalize_text($candidate);

            // Exact match
            if ($normalizedLookup === $normalizedCandidate) {
                return $candidate;
            }

            // Substring match
            if (str_contains($normalizedLookup, $normalizedCandidate) ||
                str_contains($normalizedCandidate, $normalizedLookup)) {
                return $candidate;
            }

            // Fuzzy similarity
            similar_text($normalizedLookup, $normalizedCandidate, $percent);

            if ($percent > $bestScore) {
                $bestScore = $percent;
                $bestMatch = $candidate;
            }
        }

        return $bestScore >= $threshold ? $bestMatch : null;
    }
}

if (! function_exists('normalize_text')) {
    /**
     * Normalize text for comparison (lowercase, remove accents, punctuation, trim spaces).
     *
     * @param string $text
     * @return string
     */
    function normalize_text(string $text): string
    {
        return Str::of($text)
            ->lower()
            ->ascii() // remove accents
            ->replaceMatches('/[^a-z0-9\s]/', '') // strip punctuation
            ->squish()
            ->toString();
    }
}
