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
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('razao_social')->nullable();
            $table->string('cnpj', 18)->unique();
            $table->string('inscricao_estadual')->nullable();
            $table->string('email');
            $table->string('telefone', 20);
            $table->string('site')->nullable();
            $table->text('descricao')->nullable();
            $table->string('logo')->nullable();
            $table->string('cor_primaria', 7)->default('#3B82F6');
            $table->string('cor_secundaria', 7)->default('#1F2937');
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            // Indexes
            $table->index('cnpj');
            $table->index('ativo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
