<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
        Schema::create('industry_demands', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('source_id');
            $table->string('sector');
            $table->string('demand');
            $table->string('location');
            $table->text('cluster');
            $table->timestamps();
            $table->unique(['source', 'source_id']);
        });
        Schema::create('company_industry_demand', function (Blueprint $table) {
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('industry_demand_id')->constrained()->cascadeOnDelete();
            $table->primary(['company_id', 'industry_demand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_industry_demand');
        Schema::dropIfExists('industry_demands');
        // Directory companies may still have no account; preserve those records.
    }
};
