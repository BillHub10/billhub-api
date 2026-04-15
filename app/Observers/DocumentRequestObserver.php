<?php

namespace App\Observers;

use App\Models\DocumentRequest;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DocumentRequestObserver
{
    /**
     * Handle the DocumentRequest "creating" event.
     *
     * @param DocumentRequest $request
     * @return void
     */
    public function creating(DocumentRequest $request): void
    {
        $request->expires_at = Carbon::now()->addDays(30);
        $request->token = Str::random(32);
        $request->link = Str::random(32);

        if ($request->description === 'created') {
            $request->requires = [ // AAA
                '32d',
                'articles_of_incorporation',
                'csf',
                'id',
                'power_of_attorney',
                'proof_of_address',
                'bank_account_cover',
            ];
        }

        if (auth()->check()) {
            $request->causer_id = auth()->id();
            $request->causer_type = get_class(auth()->user());
        }
    }
}
