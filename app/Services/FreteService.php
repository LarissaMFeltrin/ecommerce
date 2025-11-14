<?php

namespace App\Services;

use App\Models\ModalidadeFrete;
use App\Models\Transportadora;
use Illuminate\Support\Facades\DB;

class FreteService
{
    /**
     * Calcular opções de frete disponíveis para um CEP
     */
    public function calcularOpcoesFrete($cep, $pesoTotal = 0, $valorPedido = 0)
    {
        $cepLimpo = preg_replace('/[^0-9]/', '', $cep);

        if (strlen($cepLimpo) != 8) {
            return collect([]);
        }

        // Buscar transportadoras ativas
        $transportadoras = Transportadora::ativo()
            ->with(['modalidades' => function ($query) use ($cepLimpo) {
                $query->where('ativo', true)
                    ->where(function ($q) use ($cepLimpo) {
                        $q->whereNull('faixa_cep_inicio')
                            ->whereNull('faixa_cep_fim')
                            ->orWhere(function ($query) use ($cepLimpo) {
                                $query->where('faixa_cep_inicio', '<=', $cepLimpo)
                                    ->where('faixa_cep_fim', '>=', $cepLimpo);
                            });
                    });
            }])
            ->get();

        $opcoes = collect([]);

        foreach ($transportadoras as $transportadora) {
            foreach ($transportadora->modalidades as $modalidade) {
                // Verificar se o CEP é válido para esta modalidade
                if (!$modalidade->cepValido($cepLimpo)) {
                    continue;
                }

                $valorFrete = $modalidade->calcularFrete($pesoTotal, $cepLimpo);

                $opcoes->push([
                    'id' => $modalidade->id,
                    'id_transportadora' => $transportadora->id,
                    'transportadora' => $transportadora->nome,
                    'modalidade' => $modalidade->nome,
                    'prazo_entrega' => $modalidade->prazo_entrega,
                    'prazo_entrega_formatado' => $modalidade->prazo_entrega_formatado,
                    'valor' => $valorFrete,
                    'valor_formatado' => 'R$ ' . number_format($valorFrete, 2, ',', '.'),
                ]);
            }
        }

        // Ordenar por prazo e depois por valor
        return $opcoes->sortBy([
            ['prazo_entrega', 'asc'],
            ['valor', 'asc'],
        ])->values();
    }

    /**
     * Calcular frete para uma modalidade específica
     */
    public function calcularFreteModalidade($modalidadeId, $pesoTotal = 0, $cep = null)
    {
        $modalidade = ModalidadeFrete::ativo()->find($modalidadeId);

        if (!$modalidade) {
            return null;
        }

        if ($cep && !$modalidade->cepValido($cep)) {
            return null;
        }

        return [
            'id' => $modalidade->id,
            'transportadora' => $modalidade->transportadora->nome,
            'modalidade' => $modalidade->nome,
            'prazo_entrega' => $modalidade->prazo_entrega,
            'prazo_entrega_formatado' => $modalidade->prazo_entrega_formatado,
            'valor' => $modalidade->calcularFrete($pesoTotal, $cep),
            'valor_formatado' => 'R$ ' . number_format($modalidade->calcularFrete($pesoTotal, $cep), 2, ',', '.'),
        ];
    }

    /**
     * Calcular peso total dos itens do carrinho
     */
    public function calcularPesoTotal($itensCarrinho)
    {
        $pesoTotal = 0;

        foreach ($itensCarrinho as $item) {
            // Assumindo que produtos têm um campo 'peso' em kg
            // Se não tiver, usar um peso padrão de 0.5kg por item
            $pesoProduto = $item->produto->peso ?? 0.5;
            $pesoTotal += ($pesoProduto * $item->quantidade);
        }

        return $pesoTotal;
    }

    /**
     * Verificar se há frete grátis baseado no valor do pedido
     */
    public function verificarFreteGratis($valorPedido, $valorMinimoFreteGratis = null)
    {
        if ($valorMinimoFreteGratis === null) {
            // Buscar configuração do sistema
            try {
                $config = \App\Models\ConfiguracaoSistema::where('chave', 'frete_gratis_acima')->first();
                if ($config) {
                    $valorMinimoFreteGratis = $config->valor / 100; // Converter centavos para reais
                }
            } catch (\Exception $e) {
                $valorMinimoFreteGratis = null;
            }
        }

        if ($valorMinimoFreteGratis === null || $valorMinimoFreteGratis <= 0) {
            return false;
        }

        return $valorPedido >= $valorMinimoFreteGratis;
    }
}
