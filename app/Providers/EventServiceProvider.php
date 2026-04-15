<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\BankTransaction;
use App\Models\Bill;
use App\Models\BillHistory;
use App\Models\Client;
use App\Models\Company;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\InternalBill;
use App\Models\InternalBillRequest;
use App\Models\Opinion;
use App\Models\Payment;
use App\Models\SAT\Article69;
use App\Models\SAT\Article69B;
use App\Models\TaxSituationCertificate;
use App\Models\Transaction;
use App\Models\User;
use App\Observers\AccountObserver;
use App\Observers\BankTransactionObserver;
use App\Observers\BillHistoryObserver;
use App\Observers\BillObserver;
use App\Observers\ClientObserver;
use App\Observers\CompanyObserver;
use App\Observers\DocumentObserver;
use App\Observers\DocumentRequestObserver;
use App\Observers\InternalBillObserver;
use App\Observers\InternalBillRequestObserver;
use App\Observers\OpinionObserver;
use App\Observers\PaymentObserver;
use App\Observers\SAT\Article69BObserver;
use App\Observers\SAT\Article69Observer;
use App\Observers\TaxSituationCertificateObserver;
use App\Observers\Transaction\BalanceObserver;
use App\Observers\Transaction\TransactionObserver;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**x
     * Bootstrap services.
     */
    public function boot(): void
    {
        Account::observe(AccountObserver::class);
        BankTransaction::observe(BankTransactionObserver::class);
        Bill::observe(BillObserver::class);
        BillHistory::observe(BillHistoryObserver::class);
        Client::observe(ClientObserver::class);
        Company::observe(CompanyObserver::class);
        Document::observe(DocumentObserver::class);
        DocumentRequest::observe(DocumentRequestObserver::class);
        InternalBill::observe(InternalBillObserver::class);
        InternalBillRequest::observe(InternalBillRequestObserver::class);
        Opinion::observe(OpinionObserver::class);
        Payment::observe(PaymentObserver::class);
        Transaction::observe([
            BalanceObserver::class,
            TransactionObserver::class
        ]);
        TaxSituationCertificate::observe(TaxSituationCertificateObserver::class);
        User::observe(UserObserver::class);
        // SAT
        Article69::observe(Article69Observer::class);
        Article69B::observe(Article69BObserver::class);
    }
}
