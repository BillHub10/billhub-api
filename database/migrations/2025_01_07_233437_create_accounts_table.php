<?php

use App\Models\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('client_id')->index();
            $table->string('account_number')->unique();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->enum('type', Account::$types);
            $table->enum('bank', Account::$banks)->nullable();
            $table->string('bank_account_number', 16)->nullable();
            $table->string('clabe', 18)->nullable();
            $table->decimal('balance', 10, 2)->default(0);
            $table->datetime('opened_at');
            $table->timestamps();
            $table->foreign('client_id')
                ->references('id')
                ->on('clients')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
