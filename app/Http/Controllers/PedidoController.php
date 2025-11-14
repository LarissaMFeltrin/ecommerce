<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Carrinho;
use App\Models\Endereco;
use App\Models\Cupom;
use App\Models\ItemPedido;
use App\Models\Pagamento;
use App\Services\FreteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema as SchemaFacade;

class PedidoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Pedido::with(['itens.produto', 'endereco', 'cupom'])
            ->porUsuario(Auth::id());

        // Filtro por status
        if ($request->has('status') && $request->status !== '') {
            $query->porStatus($request->status);
        }

        // Ordenação
        $order = $request->get('order', 'recente');
        switch ($order) {
            case 'antigo':
                $query->orderBy('created_at', 'asc');
                break;
            case 'valor_maior':
                $query->orderBy('total', 'desc');
                break;
            case 'valor_menor':
                $query->orderBy('total', 'asc');
                break;
            case 'recente':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $pedidos = $query->paginate(10);

        return view('pedidos.index', compact('pedidos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Verificar se há itens no carrinho
        $itensCarrinho = Carrinho::with('produto.categoria')
            ->porUsuario(Auth::id())
            ->get();

        if ($itensCarrinho->isEmpty()) {
            return redirect()->route('carrinho.index')
                ->with('error', 'Seu carrinho está vazio. Adicione produtos antes de finalizar a compra.');
        }

        // Verificar estoque
        foreach ($itensCarrinho as $item) {
            if ($item->produto->estoque < $item->quantidade) {
                return redirect()->route('carrinho.index')
                    ->with('error', "Produto '{$item->produto->nome}' não possui estoque suficiente.");
            }
        }

        // Buscar endereços do usuário
        $enderecos = Endereco::porUsuario(Auth::id())->get();

        // Buscar cupons válidos (se a tabela existir)
        try {
            $cupons = Cupom::ativo()->valido()->get();
        } catch (\Exception $e) {
            // Se a tabela não existir ou houver erro, usar array vazio
            $cupons = collect([]);
        }

        // Calcular totais (frete será calculado dinamicamente via AJAX)
        $subtotal = $itensCarrinho->sum('subtotal');
        $frete = 0; // Será calculado quando o endereço for selecionado
        $total = $subtotal + $frete;

        return view('pedidos.create', compact('itensCarrinho', 'enderecos', 'cupons', 'subtotal', 'frete', 'total'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $rules = [
            'endereco_id' => 'required|exists:enderecos,id',
            'modalidade_frete_id' => 'required|exists:modalidades_frete,id',
            'forma_pagamento' => 'required|in:pix,cartao_credito,cartao_debito,boleto',
            'observacoes' => 'nullable|string|max:500',
        ];

        // Adicionar validação de cupom apenas se a tabela existir
        try {
            if (SchemaFacade::hasTable('cupons')) {
                $rules['cupom_codigo'] = 'nullable|exists:cupons,codigo';
            } else {
                $rules['cupom_codigo'] = 'nullable|string|max:50';
            }
        } catch (\Exception $e) {
            $rules['cupom_codigo'] = 'nullable|string|max:50';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Verificar se há itens no carrinho
        $itensCarrinho = Carrinho::with('produto')
            ->porUsuario(Auth::id())
            ->get();

        if ($itensCarrinho->isEmpty()) {
            return redirect()->route('carrinho.index')
                ->with('error', 'Seu carrinho está vazio.');
        }

        // Verificar estoque novamente
        foreach ($itensCarrinho as $item) {
            if ($item->produto->estoque < $item->quantidade) {
                return redirect()->route('carrinho.index')
                    ->with('error', "Produto '{$item->produto->nome}' não possui estoque suficiente.");
            }
        }

        try {
            DB::beginTransaction();

            // Buscar cupom se aplicado
            $cupom = null;
            $desconto = 0;
            if ($request->cupom_codigo) {
                try {
                    $cupom = Cupom::ativo()->where('codigo', $request->cupom_codigo)->first();
                    if ($cupom) {
                        $subtotal = $itensCarrinho->sum('subtotal');
                        if ($cupom->isValido($subtotal)) {
                            $desconto = $cupom->calcularDesconto($subtotal);
                        } else {
                            $cupom = null; // Cupom não é válido
                        }
                    }
                } catch (\Exception $e) {
                    // Se houver erro ao buscar cupom, ignorar
                    $cupom = null;
                }
            }

            // Buscar endereço e calcular frete
            $endereco = Endereco::find($request->endereco_id);
            $freteService = new FreteService();
            $pesoTotal = $freteService->calcularPesoTotal($itensCarrinho);

            // Calcular frete
            $freteInfo = $freteService->calcularFreteModalidade(
                $request->modalidade_frete_id,
                $pesoTotal,
                $endereco->cep
            );

            if (!$freteInfo) {
                return back()->with('error', 'Modalidade de frete inválida.')->withInput();
            }

            $frete = $freteInfo['valor'];

            // Verificar frete grátis
            $subtotal = $itensCarrinho->sum('subtotal');
            if ($freteService->verificarFreteGratis($subtotal)) {
                $frete = 0;
            }

            // Calcular totais
            $total = $subtotal + $frete - $desconto;

            // Criar pedido
            $pedido = Pedido::create([
                'id_usuario' => Auth::id(),
                'id_endereco' => $request->endereco_id,
                'id_modalidade_frete' => $request->modalidade_frete_id,
                'id_cupom' => $cupom ? $cupom->id : null,
                'status' => 'pendente',
                'subtotal' => $subtotal,
                'frete' => $frete,
                'desconto' => $desconto,
                'total' => $total,
                'observacoes' => $request->observacoes,
            ]);

            // Criar itens do pedido
            foreach ($itensCarrinho as $item) {
                ItemPedido::create([
                    'id_pedido' => $pedido->id,
                    'id_produto' => $item->id_produto,
                    'quantidade' => $item->quantidade,
                    'preco_unitario' => $item->produto->preco,
                ]);

                // Atualizar estoque
                $item->produto->decrement('estoque', $item->quantidade);
            }

            // Criar pagamento
            Pagamento::create([
                'id_pedido' => $pedido->id,
                'tipo' => $request->forma_pagamento,
                'status' => 'pendente',
                'valor' => $total,
                'referencia_externa' => 'PED' . $pedido->id . '_' . time(),
            ]);

            // Limpar carrinho
            $itensCarrinho->each->delete();

            DB::commit();

            return redirect()->route('pedidos.show', $pedido)
                ->with('success', 'Pedido realizado com sucesso! Aguardando confirmação do pagamento.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erro ao processar pedido. Tente novamente.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Pedido $pedido)
    {
        // Verificar se o usuário é dono do pedido
        if ($pedido->id_usuario !== Auth::id()) {
            abort(403, 'Acesso negado.');
        }

        $pedido->load(['itens.produto.categoria', 'endereco', 'cupom', 'pagamentos']);

        return view('pedidos.show', compact('pedido'));
    }

    /**
     * Cancelar pedido
     */
    public function cancelar(Pedido $pedido)
    {
        // Verificar se o usuário é dono do pedido
        if ($pedido->id_usuario !== Auth::id()) {
            abort(403, 'Acesso negado.');
        }

        // Verificar se pode cancelar
        if (!in_array($pedido->status, ['pendente', 'aprovado'])) {
            return back()->with('error', 'Este pedido não pode mais ser cancelado.');
        }

        try {
            DB::beginTransaction();

            // Atualizar status
            $pedido->update(['status' => 'cancelado']);

            // Restaurar estoque
            foreach ($pedido->itens as $item) {
                $item->produto->increment('estoque', $item->quantidade);
            }

            // Atualizar status do pagamento
            $pedido->pagamentos()->update(['status' => 'cancelado']);

            DB::commit();

            return back()->with('success', 'Pedido cancelado com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erro ao cancelar pedido. Tente novamente.');
        }
    }

    /**
     * Aplicar cupom
     */
    public function aplicarCupom(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|exists:cupons,codigo',
        ]);

        $cupom = Cupom::ativo()->where('codigo', $request->codigo)->first();

        if (!$cupom || !$cupom->isValido()) {
            return response()->json([
                'success' => false,
                'message' => 'Cupom inválido ou expirado.'
            ]);
        }

        // Calcular desconto baseado no carrinho atual
        $itensCarrinho = Carrinho::with('produto')
            ->porUsuario(Auth::id())
            ->get();

        $subtotal = $itensCarrinho->sum('subtotal');
        $desconto = $cupom->calcularDesconto($subtotal);

        if ($desconto == 0) {
            return response()->json([
                'success' => false,
                'message' => 'Valor mínimo não atingido para este cupom.'
            ]);
        }

        return response()->json([
            'success' => true,
            'cupom' => [
                'codigo' => $cupom->codigo,
                'descricao' => $cupom->descricao,
                'desconto' => $desconto,
                'desconto_formatado' => 'R$ ' . number_format($desconto, 2, ',', '.'),
            ],
            'novo_total' => $subtotal - $desconto,
            'novo_total_formatado' => 'R$ ' . number_format($subtotal - $desconto, 2, ',', '.'),
        ]);
    }

    /**
     * Buscar endereço por CEP usando ViaCEP
     */
    public function buscarCep(Request $request)
    {
        $request->validate([
            'cep' => 'required|string|size:8',
        ]);

        $cep = preg_replace('/[^0-9]/', '', $request->cep);

        if (strlen($cep) !== 8) {
            return response()->json([
                'success' => false,
                'message' => 'CEP deve ter 8 dígitos'
            ], 400);
        }

        try {
            // Buscar CEP usando ViaCEP (API gratuita)
            $response = Http::timeout(10)->get("https://viacep.com.br/ws/{$cep}/json/");

            if (!$response->successful()) {
                throw new \Exception('Erro ao consultar ViaCEP');
            }

            $data = $response->json();

            // Verificar se o CEP foi encontrado
            if (isset($data['erro'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'CEP não encontrado. Por favor, preencha os dados manualmente.'
                ], 404);
            }

            // Mapear resposta da ViaCEP para nosso formato
            $endereco = [
                'rua' => $data['logradouro'] ?? '',
                'bairro' => $data['bairro'] ?? '',
                'cidade' => $data['localidade'] ?? '',
                'estado' => $data['uf'] ?? '',
            ];

            return response()->json([
                'success' => true,
                'endereco' => $endereco,
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao buscar CEP: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar CEP. Por favor, preencha os dados manualmente.'
            ], 500);
        }
    }

    /**
     * Salvar endereço
     */
    public function salvarEndereco(Request $request)
    {
        $request->validate([
            'cep' => 'required|string|min:8|max:9',
            'rua' => 'required|string|max:255',
            'numero' => 'required|string|max:20',
            'complemento' => 'nullable|string|max:255',
            'bairro' => 'required|string|max:255',
            'cidade' => 'required|string|max:255',
            'estado' => 'required|string|min:2|max:50',
            'tipo' => 'required|in:residencial,comercial,cobranca,entrega',
            'principal' => 'nullable|boolean',
        ]);

        try {
            // Limpar CEP (remover hífen)
            $cep = preg_replace('/[^0-9]/', '', $request->cep);

            // Garantir que o estado está em maiúsculas e tem 2 caracteres
            $estado = strtoupper($request->estado);
            if (strlen($estado) > 2) {
                // Se vier como nome completo, converter para sigla
                $estado = $this->converterEstadoParaSigla($estado);
            }

            $endereco = Endereco::create([
                'id_usuario' => Auth::id(),
                'cep' => $cep,
                'logradouro' => $request->rua, // Mapear 'rua' para 'logradouro'
                'numero' => $request->numero,
                'complemento' => $request->complemento ?? null,
                'bairro' => $request->bairro,
                'cidade' => $request->cidade,
                'estado' => $estado,
                'pais' => 'Brasil',
                'tipo' => $request->tipo ?? 'residencial', // Usar o tipo selecionado pelo usuário
                'ativo' => true,
            ]);

            return response()->json([
                'success' => true,
                'endereco' => $endereco,
                'message' => 'Endereço salvo com sucesso!'
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao salvar endereço: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar endereço: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Converter nome do estado para sigla
     */
    private function converterEstadoParaSigla($estado)
    {
        $estados = [
            'ACRE' => 'AC',
            'AC' => 'AC',
            'ALAGOAS' => 'AL',
            'AL' => 'AL',
            'AMAPÁ' => 'AP',
            'AP' => 'AP',
            'AMAZONAS' => 'AM',
            'AM' => 'AM',
            'BAHIA' => 'BA',
            'BA' => 'BA',
            'CEARÁ' => 'CE',
            'CE' => 'CE',
            'DISTRITO FEDERAL' => 'DF',
            'DF' => 'DF',
            'ESPÍRITO SANTO' => 'ES',
            'ES' => 'ES',
            'GOIÁS' => 'GO',
            'GO' => 'GO',
            'MARANHÃO' => 'MA',
            'MA' => 'MA',
            'MATO GROSSO' => 'MT',
            'MT' => 'MT',
            'MATO GROSSO DO SUL' => 'MS',
            'MS' => 'MS',
            'MINAS GERAIS' => 'MG',
            'MG' => 'MG',
            'PARÁ' => 'PA',
            'PA' => 'PA',
            'PARAÍBA' => 'PB',
            'PB' => 'PB',
            'PARANÁ' => 'PR',
            'PR' => 'PR',
            'PERNAMBUCO' => 'PE',
            'PE' => 'PE',
            'PIAUÍ' => 'PI',
            'PI' => 'PI',
            'RIO DE JANEIRO' => 'RJ',
            'RJ' => 'RJ',
            'RIO GRANDE DO NORTE' => 'RN',
            'RN' => 'RN',
            'RIO GRANDE DO SUL' => 'RS',
            'RS' => 'RS',
            'RONDÔNIA' => 'RO',
            'RO' => 'RO',
            'RORAIMA' => 'RR',
            'RR' => 'RR',
            'SANTA CATARINA' => 'SC',
            'SC' => 'SC',
            'SÃO PAULO' => 'SP',
            'SP' => 'SP',
            'SERGIPE' => 'SE',
            'SE' => 'SE',
            'TOCANTINS' => 'TO',
            'TO' => 'TO',
        ];

        $estadoUpper = strtoupper($estado);
        return $estados[$estadoUpper] ?? $estado;
    }

    /**
     * Calcular opções de frete disponíveis
     */
    public function calcularFrete(Request $request)
    {
        $request->validate([
            'endereco_id' => 'required|exists:enderecos,id',
        ]);

        $endereco = Endereco::find($request->endereco_id);

        // Buscar itens do carrinho
        $itensCarrinho = Carrinho::with('produto')
            ->porUsuario(Auth::id())
            ->get();

        if ($itensCarrinho->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Carrinho vazio.'
            ], 400);
        }

        $freteService = new FreteService();
        $pesoTotal = $freteService->calcularPesoTotal($itensCarrinho);
        $subtotal = $itensCarrinho->sum('subtotal');

        // Buscar opções de frete
        $opcoes = $freteService->calcularOpcoesFrete($endereco->cep, $pesoTotal, $subtotal);

        // Verificar frete grátis
        $freteGratis = $freteService->verificarFreteGratis($subtotal);

        if ($freteGratis && $opcoes->count() > 0) {
            // Adicionar opção de frete grátis
            $opcoes = $opcoes->map(function ($opcao) {
                $opcao['valor'] = 0;
                $opcao['valor_formatado'] = 'Grátis';
                $opcao['frete_gratis'] = true;
                return $opcao;
            });
        }

        return response()->json([
            'success' => true,
            'opcoes' => $opcoes,
            'frete_gratis_disponivel' => $freteGratis,
        ]);
    }
}
