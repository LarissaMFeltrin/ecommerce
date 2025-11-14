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
        Schema::table('pagamentos', function (Blueprint $table) {
            // Adicionar campos faltantes apenas se não existirem
            if (!Schema::hasColumn('pagamentos', 'codigo_transacao')) {
                $table->string('codigo_transacao', 255)->nullable()->after('referencia_externa');
            }

            if (!Schema::hasColumn('pagamentos', 'processado_em')) {
                $table->timestamp('processado_em')->nullable()->after('referencia_externa');
            }

            if (!Schema::hasColumn('pagamentos', 'data_pagamento')) {
                $table->timestamp('data_pagamento')->nullable()->after('processado_em');
            }

            if (!Schema::hasColumn('pagamentos', 'empresa_id')) {
                $table->unsignedBigInteger('empresa_id')->nullable()->after('data_pagamento');
                $table->foreign('empresa_id')->references('id')->on('empresas')->onDelete('set null');
            }

            // Remover criado_em se existir e adicionar timestamps se não existirem
            if (Schema::hasColumn('pagamentos', 'criado_em')) {
                $table->dropColumn('criado_em');
            }

            if (!Schema::hasColumn('pagamentos', 'created_at')) {
                $table->timestamps();
            }

            // Adicionar índices se não existirem
            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            $indexesFound = $sm->listTableIndexes('pagamentos');

            if (!isset($indexesFound['pagamentos_empresa_id_index'])) {
                $table->index('empresa_id');
            }

            if (!isset($indexesFound['pagamentos_status_index'])) {
                $table->index('status');
            }

            if (!isset($indexesFound['pagamentos_tipo_index'])) {
                $table->index('tipo');
            }

            if (!isset($indexesFound['pagamentos_referencia_externa_index'])) {
                $table->index('referencia_externa');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pagamentos', function (Blueprint $table) {
            // Remover índices
            $table->dropIndex(['empresa_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['tipo']);
            $table->dropIndex(['referencia_externa']);

            // Remover foreign key
            $table->dropForeign(['empresa_id']);

            // Remover campos adicionados
            $table->dropColumn(['codigo_transacao', 'processado_em', 'data_pagamento', 'empresa_id']);
            $table->dropTimestamps();

            // Restaurar criado_em
            $table->timestamp('criado_em')->useCurrent();
        });
    }
};
