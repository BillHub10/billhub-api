<?php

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
        Schema::create('client_account', function (Blueprint $table) {
            $table->foreignUuid('promoter_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->foreignUuid('client_id')
                ->constrained('clients')
                ->onDelete('cascade');
            $table->foreignUuid('account_id')
                ->constrained('accounts')
                ->onDelete('cascade');
            $table->primary(['promoter_id', 'client_id', 'account_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_account');
    }
};
