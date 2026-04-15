<?php

use App\Http\Controllers\API\V1\AccountController;
use App\Http\Controllers\API\V1\AssignmentController;
use App\Http\Controllers\API\V1\AuthController;
use App\Http\Controllers\API\V1\BankAccountCheckbookController;
use App\Http\Controllers\API\V1\BankAccountController;
use App\Http\Controllers\API\V1\BankController;
use App\Http\Controllers\API\V1\BankTransactionController;
use App\Http\Controllers\API\V1\BillController;
use App\Http\Controllers\API\V1\BranchController;
use App\Http\Controllers\API\V1\CashProviderController;
use App\Http\Controllers\API\V1\CityController;
use App\Http\Controllers\API\V1\ClientController;
use App\Http\Controllers\API\V1\CompanyController;
use App\Http\Controllers\API\V1\ConceptController;
use App\Http\Controllers\API\V1\CountryController;
use App\Http\Controllers\API\V1\DailySalesTotalController;
use App\Http\Controllers\API\V1\DocumentRequestController;
use App\Http\Controllers\API\V1\InternalBillController;
use App\Http\Controllers\API\V1\InternalBillRequestController;
use App\Http\Controllers\API\V1\InternalBillRequestItemController;
use App\Http\Controllers\API\V1\MicroSipController;
use App\Http\Controllers\API\V1\NotificationController;
use App\Http\Controllers\API\V1\ReportController;
use App\Http\Controllers\API\V1\SATController;
use App\Http\Controllers\API\V1\StatisticsController;
use App\Http\Controllers\API\V1\TemplateController;
use App\Http\Controllers\API\V1\HelpDeskController;
use App\Http\Controllers\API\V1\IndustryController;
use App\Http\Controllers\API\V1\InvitationController;
use App\Http\Controllers\API\V1\OCRController;
use App\Http\Controllers\API\V1\StateController;
use App\Http\Controllers\API\V1\TransactionController;
use App\Http\Controllers\API\V1\UploadController;
use App\Http\Controllers\API\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'auth'], function () {

    Route::post('two-factor-login', [AuthController::class, 'twoFactorLogin'])->middleware('throttle:two-factor');
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:sanctum');

});

Route::group(['prefix' => 'v1'], function () {

    Route::group(['middleware' => ['auth:sanctum']], function () {

        // Accounts
        Route::get('accounts', [AccountController::class, 'index']);
        Route::get('accounts/{id}', [AccountController::class, 'get']);
        Route::post('accounts', [AccountController::class, 'store']);
        Route::put('accounts/{id}', [AccountController::class, 'update']);
        Route::delete('accounts/{id}', [AccountController::class, 'delete']);
        Route::get('accounts/{id}/templates', [AccountController::class, 'templates']);
        Route::get('accounts/{id}/transactions', [AccountController::class, 'transactions']);;

        // Assignments
        Route::get('assignments', [AssignmentController::class, 'index']);
        Route::get('assignments/{id}', [AssignmentController::class, 'get']);
        Route::post('assignments', [AssignmentController::class, 'store']);
        Route::put('assignments/{id}', [AssignmentController::class, 'update']);
        Route::delete('assignments/{id}', [AssignmentController::class, 'delete']);
        Route::get('assignments/{id}/helpdesks', [AssignmentController::class, 'helpDesks']);
        Route::get('assignments/{id}/promoters', [AssignmentController::class, 'clients']);
        Route::put('assignments/{id}/users', [AssignmentController::class, 'syncUsers']);
        Route::get('assignments/{id}/companies', [AssignmentController::class, 'companies']);
        Route::put('assignments/{id}/companies', [AssignmentController::class, 'syncCompanies']);

        // Banks
        Route::get('banks', [BankController::class, 'index']);
        Route::get('bank/{id}', [BankController::class, 'get']);
        Route::post('bank', [BankController::class, 'store']);
        Route::put('bank/{id}', [BankController::class, 'update']);
        Route::delete('bank/{id}', [BankController::class, 'delete']);

        Route::get('bank-accounts', [BankAccountController::class, 'index']);
        Route::get('bank-accounts/{id}', [BankAccountController::class, 'get']);
        Route::post('bank-accounts', [BankAccountController::class, 'store']);
        Route::put('bank-accounts/{id}', [BankAccountController::class, 'update']);
        Route::delete('bank-accounts/{id}', [BankAccountController::class, 'delete']);
        Route::post('bank-accounts/{id}/documents', [BankAccountController::class, 'storeDocument']);
        Route::get('bank-accounts/{id}/documents', [BankAccountController::class, 'documents']);
        Route::get('bank-accounts/{id}/checkbooks', [BankAccountController::class, 'checkbooks']);
        Route::get('bank-accounts/{id}/uploads', [BankAccountController::class, 'uploads']);
        Route::post('bank-accounts/{id}/holds', [BankAccountController::class, 'createHold']);
        Route::get('bank-accounts/{id}/holds', [BankAccountController::class, 'holds']);
        Route::delete('bank-accounts/{id}/holds/{hold_id}', [BankAccountController::class, 'deleteHold']);

        Route::get('bank-account-checkbooks', [BankAccountCheckbookController::class, 'index']);
        Route::get('bank-account-checkbooks/{id}', [BankAccountCheckbookController::class, 'get']);
        Route::post('bank-account-checkbooks', [BankAccountCheckbookController::class, 'store']);
        Route::put('bank-account-checkbooks/{id}', [BankAccountCheckbookController::class, 'update']);
        Route::delete('bank-account-checkbooks/{id}', [BankAccountCheckbookController::class, 'delete']);

        Route::get('bank-transactions', [BankTransactionController::class, 'index']);
        Route::get('bank-transactions/{id}', [BankTransactionController::class, 'get']);
        Route::post('bank-transactions', [BankTransactionController::class, 'store']);
        Route::delete('bank-transactions/{id}', [BankTransactionController::class, 'delete']);

        // Branches
        Route::get('branches', [BranchController::class, 'index']);
        Route::get('branches/{id}', [BranchController::class, 'get']);
        Route::post('branches', [BranchController::class, 'store']);
        Route::put('branches/{id}', [BranchController::class, 'update']);
        Route::delete('branches/{id}', [BranchController::class, 'delete']);

        // Bills
        Route::get('bills', [BillController::class, 'index']);
        Route::get('bills/export', [BillController::class, 'exportAll']);
        Route::get('bills/export/returns', [BillController::class, 'exportReturns']);
        Route::get('bills/export/accounts/{bank}', [BillController::class, 'exportAccounts']);
        Route::get('bills/{id}', [BillController::class, 'get']);
        Route::post('bills', [BillController::class, 'store']);
        Route::put('bills/{id}', [BillController::class, 'update']);
        Route::post('bills/{id}/field/{field}', [BillController::class, 'updateField']);
        Route::put('bills/{id}/notes', [BillController::class, 'addNotes']);
        Route::post('bills/{id}/take', [BillController::class, 'take']);
        Route::post('bills/{id}/next', [BillController::class, 'next']);
        Route::post('bills/{id}/cancel', [BillController::class, 'cancel']);
        Route::get('bills/{id}/export', [BillController::class, 'export']);
        Route::post('bills/{id}/payments', [BillController::class, 'addPayment']);
        Route::delete('bills/{id}', [BillController::class, 'delete']);
        Route::get('bills/{bill}/history', [BillController::class, 'history']);

        // Cash providers
        Route::get('cash-providers', [CashProviderController::class, 'index']);
        Route::get('cash-providers/{id}', [CashProviderController::class, 'get']);
        Route::post('cash-providers', [CashProviderController::class, 'store']);
        Route::put('cash-providers/{id}', [CashProviderController::class, 'update']);
        Route::delete('cash-providers/{id}', [CashProviderController::class, 'delete']);
        Route::get('cash-providers/{id}/companies', [CashProviderController::class, 'companies']);

        // Cities
        Route::get('cities', [CityController::class, 'index']);

        // Clients
        Route::get('clients', [ClientController::class, 'index']);
        Route::get('clients/{id}', [ClientController::class, 'get']);
        Route::post('clients', [ClientController::class, 'store']);
        Route::put('clients/{id}', [ClientController::class, 'update']);
        Route::delete('clients/{id}', [ClientController::class, 'delete']);
        Route::get('clients/{id}/accounts', [ClientController::class, 'accounts']);
        Route::get('clients/{id}/bank-accounts', [ClientController::class, 'bankAccounts']);
        Route::get('clients/{id}/concepts', [ClientController::class, 'concepts']);
        Route::post('clients/{id}/concepts', [ClientController::class, 'addConcept']);
        Route::post('clients/{id}/concepts', [ClientController::class, 'deleteConcept']);
        Route::get('clients/{id}/fee', [ClientController::class, 'fee']);
        Route::post('clients/{id}/fee', [ClientController::class, 'addFee']);
        Route::put('clients/{id}/fee/{fee_id}', [ClientController::class, 'updateFee']);
        Route::get('clients/{id}/templates', [ClientController::class, 'templates']);

        // Companies
        Route::get('companies', [CompanyController::class, 'index']);
        Route::get('companies/{id}', [CompanyController::class, 'get']);
        Route::post('companies', [CompanyController::class, 'store']);
        Route::put('companies/{id}', [CompanyController::class, 'update']);
        Route::delete('companies/{id}', [CompanyController::class, 'delete']);
        Route::get('companies/{id}/accounts', [CompanyController::class, 'accounts']);
        Route::get('companies/{id}/bank-accounts', [CompanyController::class, 'bankAccounts']);
        Route::put('companies/{id}/approve', [CompanyController::class, 'approve']);
        Route::put('companies/{id}/reject', [CompanyController::class, 'reject']);
        Route::post('companies/{id}/32d', [CompanyController::class, 'opinion32d']);
        Route::post('companies/{id}/csf', [CompanyController::class, 'csf']);
        Route::get('companies/{id}/cash-providers', [CompanyController::class, 'cashProviders']);
        Route::get('companies/{id}/concepts', [CompanyController::class, 'concepts']);
        Route::post('companies/{id}/concepts', [CompanyController::class, 'addConcept']);
        Route::post('companies/{id}/concepts', [CompanyController::class, 'deleteConcept']);
        Route::get('companies/{id}/document-requests', [CompanyController::class, 'documentRequests']);
        Route::get('companies/{id}/documents', [CompanyController::class, 'documents']);
        Route::get('companies/{id}/internal-bill-request-items', [CompanyController::class, 'internalBillRequestItems']);;
        Route::get('companies/{id}/regimes', [CompanyController::class, 'regimes']);
        Route::get('companies/{id}/status-logs', [CompanyController::class, 'statusLogs']);
        Route::get('companies/{id}/templates', [CompanyController::class, 'templates']);
        Route::put('companies/{id}/assignments/{label}', [CompanyController::class, 'syncAssignments']);

        // Concepts
        Route::get('concepts', [ConceptController::class, 'index']);
        Route::get('concepts/{id}', [ConceptController::class, 'get']);
        Route::post('concepts', [ConceptController::class, 'store']);
        Route::put('concepts/{id}', [ConceptController::class, 'update']);
        Route::delete('concepts/{id}', [ConceptController::class, 'delete']);
        Route::get('concepts/{id}/clients', [ConceptController::class, 'clients']);

        // Countries
        Route::get('countries', [CountryController::class, 'index']);
        Route::get('countries/{id}/states', [CountryController::class, 'states']);

        Route::get('daily-sales-totals', [DailySalesTotalController::class, 'index']);

        // Document requests
        Route::get('document-requests', [DocumentRequestController::class, 'index']);
        Route::get('document-requests/{id}', [DocumentRequestController::class, 'get']);
        Route::post('document-requests', [DocumentRequestController::class, 'store']);
        Route::put('document-requests/{id}', [DocumentRequestController::class, 'update']);
        Route::delete('document-requests/{id}', [DocumentRequestController::class, 'delete']);
        Route::get('document-requests/{id}/documents', [DocumentRequestController::class, 'documents']);
        Route::post('document-requests/{id}/documents', [DocumentRequestController::class, 'addDocument']);

        // Help desks
        Route::get('helpdesks', [HelpDeskController::class, 'index']);
        Route::get('helpdesks/{id}', [HelpDeskController::class, 'get']);
        Route::post('helpdesks', [HelpDeskController::class, 'store']);
        Route::put('helpdesks/{id}', [HelpDeskController::class, 'update']);
        Route::delete('helpdesks/{id}', [HelpDeskController::class, 'delete']);
        Route::get('helpdesks/{id}/assignments', [HelpDeskController::class, 'assignments']);
        Route::put('helpdesks/{id}/assignments', [HelpDeskController::class, 'syncAssignments']);
        Route::get('helpdesks/{id}/users', [HelpDeskController::class, 'users']);

        // Industries
        Route::get('industries', [IndustryController::class, 'index']);
        Route::get('industries/{id}', [IndustryController::class, 'get']);
        Route::post('industries', [IndustryController::class, 'store']);
        Route::put('industries/{id}', [IndustryController::class, 'update']);
        Route::delete('industries/{id}', [IndustryController::class, 'delete']);
        Route::get('industries/{id}/concepts', [IndustryController::class, 'concepts']);
        Route::get('industries/{id}/credit-cycles', [IndustryController::class, 'creditCycles']);
        Route::get('industries/{id}/credit-transactions', [IndustryController::class, 'creditTransactions']);

        // Invitations
        Route::get('invitations', [InvitationController::class, 'index']);
        Route::post('invitations/send', [InvitationController::class, 'store']);
        Route::post('invitations/{id}/resend', [InvitationController::class, 'resend']);

        // Internal bills
        Route::get('internal-bills', [InternalBillController::class, 'index']);
        Route::get('internal-bills/export', [InternalBillController::class, 'exportAll']);
        Route::get('internal-bills/{id}', [InternalBillController::class, 'get']);
        Route::delete('internal-bills/{id}', [InternalBillController::class, 'delete']);
        Route::post('internal-bills/{id}/cancel', [InternalBillController::class, 'cancel']);

        // Internal bills requests
        Route::get('internal-bill-requests', [InternalBillRequestController::class, 'index']);
        Route::get('internal-bill-requests/{id}', [InternalBillRequestController::class, 'get']);
        Route::post('internal-bill-requests', [InternalBillRequestController::class, 'store']);
        Route::post('internal-bill-requests/{id}/cancel', [InternalBillRequestController::class, 'cancel']);
        Route::put('internal-bill-requests/{id}', [InternalBillRequestController::class, 'update']);
        Route::post('internal-bill-requests/{id}/next', [InternalBillRequestController::class, 'next']);
        Route::delete('internal-bill-requests', [InternalBillRequestController::class, 'delete']);
        Route::post('internal-bill-requests/{id}/attach-payments', [InternalBillRequestController::class, 'attachPayments']);
        Route::post('internal-bill-requests/{id}/payments', [InternalBillRequestController::class, 'syncPayments']);
        Route::get('internal-bill-requests/{id}/activity-log', [InternalBillRequestController::class, 'activityLog']);
        Route::post('internal-bill-requests/{id}/verification/approve', [InternalBillRequestController::class, 'approveVerification']);
        Route::post('internal-bill-requests/{id}/billing/complete', [InternalBillRequestController::class, 'completeBilling']);

        // Internal bill items
        Route::get('internal-bill-request-items', [InternalBillRequestItemController::class, 'index']);
        Route::get('internal-bill-request-items/{id}', [InternalBillRequestItemController::class, 'get']);
        Route::put('internal-bill-request-items/{id}', [InternalBillRequestItemController::class, 'update']);
        Route::post('internal-bill-request-items/{id}/payments', [InternalBillRequestItemController::class, 'addPayments']);

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::put('notifications/read', [NotificationController::class, 'allRead']);
        Route::put('notifications/{id}/read', [NotificationController::class, 'read']);
        Route::delete('notifications/{id}', [NotificationController::class, 'delete']);

        // Reports

        // SAT
        Route::delete('sat/article69/{rfc}', [SATController::class, 'deleteArticle69']);
        Route::delete('sat/article69b/{rfc}', [SATController::class, 'deleteArticle69b']);

        // States
        Route::get('states', [StateController::class, 'index']);
        Route::get('states/{id}/cities', [StateController::class, 'cities']);

        // Stats
        Route::get('stats/bills/count', [StatisticsController::class, 'billsCount']);
        Route::get('stats/clients/count', [StatisticsController::class, 'clientsCount']);
        Route::get('stats/companies/count', [StatisticsController::class, 'companiesCount']);
        Route::get('stats/users/count', [StatisticsController::class, 'usersCount']);

        // Fee templates
        Route::get('templates', [TemplateController::class, 'index']);
        Route::get('templates/{id}', [TemplateController::class, 'get']);
        Route::post('templates', [TemplateController::class, 'store']);
        Route::put('templates/{id}', [TemplateController::class, 'update']);
        Route::delete('templates/{id}', [TemplateController::class, 'delete']);
        Route::get('templates/{id}/fees', [TemplateController::class, 'fees']);

        // Transactions
        Route::get('transactions', [TransactionController::class, 'index']);
        Route::get('transactions/{id}', [TransactionController::class, 'get']);
        Route::get('transactions/{id}/tracking', [TransactionController::class, 'tracking']);
        Route::get('transactions/{id}/folio', [TransactionController::class, 'folio']);
        Route::post('transactions', [TransactionController::class, 'store']);
        Route::put('transactions/{id}', [TransactionController::class, 'update']);

        // Users
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{id}', [UserController::class, 'get']);
        Route::post('users', [UserController::class, 'store']);
        Route::post('users/import', [UserController::class, 'import']);
        Route::put('users/{id}', [UserController::class, 'update']);
        Route::post('users/{id}/field/{field}', [UserController::class, 'updateField']);
        Route::delete('users/{id}', [UserController::class, 'delete']);
        Route::post('users/{id}/password-reset', [UserController::class, 'passwordReset']);
        Route::get('users/{id}/authentication-log', [UserController::class, 'authLog']);
        Route::get('users/{id}/assignments', [UserController::class, 'assignments']);
        Route::get('users/{id}/buyers', [UserController::class, 'buyers']);
        Route::get('users/{id}/buyers/{buyer_id}', [UserController::class, 'buyer']);
        Route::put('users/{id}/buyers/{buyer_id}', [UserController::class, 'updateBuyer']);
        Route::put('users/{id}/buyers/{buyer_id}/detach', [UserController::class, 'detachBuyer']);
        Route::get('users/{id}/seller', [UserController::class, 'seller']);
        Route::get('users/{id}/commissions', [UserController::class, 'commissions']);
        Route::put('users/{id}/assignments', [UserController::class, 'syncAssignments']);
        Route::get('users/{id}/associates', [UserController::class, 'associates']);
        Route::get('users/{id}/promoters', [UserController::class, 'promoters']);
        Route::get('users/{id}/client', [UserController::class, 'client']);
        Route::get('users/{id}/clients', [UserController::class, 'clients']);
        Route::get('users/{id}/companies', [UserController::class, 'companies']);
        Route::get('users/{id}/companies/incomes', [UserController::class, 'incomes']);
        Route::put('users/{id}/companies', [UserController::class, 'syncCompanies']);
        Route::get('users/{id}/companies/{company_id}/accounts', [UserController::class, 'companyAccounts']);
        Route::put('users/{id}/companies/{company_id}/accounts', [UserController::class, 'syncCompanyAccounts']);
        //Route::get('users/{id}/helpdesk', [UserController::class, 'helpDesk']);
        Route::get('users/{id}/helpdesks', [UserController::class, 'helpDesks']);
        Route::put('users/{id}/helpdesks', [UserController::class, 'syncHelpDesks']);
        Route::get('users/{id}/notifications', [UserController::class, 'notifications']);

        Route::get('users/{id}/{promoter_id}/accounts', [ClientController::class, 'promoterAccounts']);
        Route::post('users/{id}/{promoters}/{promoter_id}/accounts', [ClientController::class, 'syncPromoterAccounts']);

    });

    Route::put('microsip/databases', [MicroSipController::class, 'syncDatabases']);

    Route::get('reports/company-status-logs', [ReportController::class, 'companyStatusLogs']);

    Route::post('ocr/32d', [OCRController::class, 'opinion32d']);
    Route::post('ocr/csf', [OCRController::class, 'csf']);
    Route::post('ocr/{type}', [OCRController::class, 'extract']);
    Route::post('ocr/{type}/validate', [OCRController::class, 'validate']);

    Route::post('uploads/document-request/{token}', [UploadController::class, 'uploadDocument']);
    Route::get('uploads/validate-token/{token}', [UploadController::class, 'validateToken']);

    Route::get('sat/article69', [SATController::class, 'article69']);
    Route::get('sat/article69b', [SATController::class, 'article69b']);
    Route::get('sat/regimes', [SATController::class, 'regimes']);

});
