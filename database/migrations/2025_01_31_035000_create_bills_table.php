<?php

use App\Models\Bill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('accounts');
            $table->foreignUuid('client_id')->constrained('clients');
            $table->foreignUuid('template_id')->nullable()->constrained('templates');
            $table->foreignUuid('industry_id')->constrained('industries');
            $table->foreignUuid('company_id')->constrained('companies');
            $table->string('type');
            $table->enum('status', Bill::$invoiceStatuses)->default('pending');
            $table->string('status');
            $table->decimal('total');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
