<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use InvalidArgumentException;
use Throwable;

class UpdateSATBlacklistDocument implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Document name.
     *
     * @var string
     */
    public string $document;

    /**
     * Mapping of document names to model classes.
     *
     * @var array<string, class-string>
     */
    protected static array $modelMap = [
        'alleged' => \App\Support\SAT\Blacklist\Models\Alleged::class,
        'cleared' => \App\Support\SAT\Blacklist\Models\Cleared::class,
        'definitive' => \App\Support\SAT\Blacklist\Models\Definitive::class,
        'enforceable' => \App\Support\SAT\Blacklist\Models\Enforceable::class,
        'favorable-sentence' => \App\Support\SAT\Blacklist\Models\FavorableSentence::class,
        'finalized' => \App\Support\SAT\Blacklist\Models\Finalized::class,
        'list69b' => \App\Support\SAT\Blacklist\Models\Article69B::class,
        'sentenced' => \App\Support\SAT\Blacklist\Models\Sentenced::class,
        'unlocatable' => \App\Support\SAT\Blacklist\Models\Article69::class,
    ];

    /**
     * Create a new job instance.
     *
     * @param string $document
     */
    public function __construct(string $document)
    {
        $this->document = $document;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $modelClass = self::$modelMap[$this->document] ?? null;

        if (! $modelClass) {
            throw new InvalidArgumentException("Invalid document type: {$this->document}");
        }

        $modelClass::updateAll();
    }

    /**
     * Handle failed job.
     *
     * @param Throwable $exception
     * @return void
     */
    public function failed(Throwable $exception): void
    {
        logger()->error("Failed to update SAT blacklist for '{$this->document}': {$exception->getMessage()}");
    }
}
