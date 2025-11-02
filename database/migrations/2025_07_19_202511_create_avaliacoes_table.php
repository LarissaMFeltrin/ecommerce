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
        Schema::create('avaliacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_usuario');
            $table->unsignedBigInteger('id_produto');
            $table->integer('nota');
            $table->text('comentario');
            $table->enum('status', ['pendente', 'aprovado', 'rejeitado'])->default('pendente');
            $table->text('resposta_admin')->nullable();
            $table->timestamp('data_resposta')->nullable();
            $table->integer('util_count')->default(0);
            $table->integer('nao_util_count')->default(0);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('id_usuario')->references('id')->on('usuarios')->onDelete('cascade');
            $table->foreign('id_produto')->references('id')->on('produtos')->onDelete('cascade');
            $table->foreign('empresa_id')->references('id')->on('empresas')->onDelete('cascade');

            // Indexes
            $table->index('id_usuario');
            $table->index('id_produto');
            $table->index('empresa_id');
            $table->index('status');

            // Unique constraint para evitar avaliações duplicadas
            $table->unique(['id_usuario', 'id_produto']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avaliacoes');
    }
};
