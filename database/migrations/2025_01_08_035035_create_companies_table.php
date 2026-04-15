<?php

use App\Models\Company;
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
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('client_id')->index()->nullable();
            $table->string('alias', 255);
            $table->string('name', 255);
            $table->string('trade_name', 255)->nullable();
            $table->string('rfc', 13);
            $table->enum('type', Company::$types);
            $table->enum('entity_type', Company::$entityTypes);
            $table->string('regime', 255)->nullable();
            $table->date('start_date')->nullable();
            $table->date('last_updated_date')->nullable();
            $table->string('address_type', 50)->nullable();
            $table->string('address_street_name', 255)->nullable();
            $table->string('address_ext_num', 50)->nullable();
            $table->string('address_int_num', 50)->nullable();
            $table->string('address_zipcode', 10)->nullable();
            $table->string('address_state', 255)->nullable();
            $table->string('address_city', 255)->nullable();
            $table->string('address_neighborhood', 255)->nullable();
            $table->string('address_cross_street_1', 255)->nullable();
            $table->string('address_cross_street_2', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_repse')->default(false);
            $table->uuid('industry_id')->index()->nullable();
            $table->timestamps();
            $table->foreign('industry_id')
                ->references('id')
                ->on('industries')
                ->onDelete('set null');
            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
