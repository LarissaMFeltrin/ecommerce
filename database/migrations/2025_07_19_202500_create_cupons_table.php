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
        Schema::create('cupons', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->enum('tipo', ['valor_fixo', 'percentual'])->default('valor_fixo');
            $table->decimal('valor', 10, 2)->nullable(); // Valor fixo de desconto
            $table->decimal('percentual', 5, 2)->nullable(); // Percentual de desconto
            $table->decimal('valor_minimo', 10, 2)->nullable(); // Valor mínimo do pedido para usar o cupom
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->integer('maximo_usos')->nullable(); // Máximo de vezes que pode ser usado
            $table->integer('usos_atuais')->default(0); // Quantas vezes já foi usado
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('empresa_id')->references('id')->on('empresas')->onDelete('cascade');

            // Indexes
            $table->index('codigo');
            $table->index('ativo');
            $table->index('data_inicio');
            $table->index('data_fim');
            $table->index('empresa_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cupons');
    }
};