<?php

namespace App\Http\Controllers;

use App\Models\Pagamento;
use App\Models\Pedido;
use App\Models\Usuario;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PagamentoController extends Controller
{
    private MercadoPagoService $mercadoPagoService;

    public function __construct(MercadoPagoService $mercadoPagoService)
    {
        $this->mercadoPagoService = $mercadoPagoService;
    }

    /**
     * Processar pagamento do pedido
     */
    public function processar(Request $request, Pedido $pedido)
    {
        // Verificar se o usuário é dono do pedido
        if ($pedido->id_usuario !== Auth::id()) {
            abort(403, 'Acesso negado.');
        }

        // Verificar se o pedido pode ser pago
        if ($pedido->status !== 'pendente') {
            return back()->with('error', 'Este pedido não pode ser pago.');
        }

        $pagamento = $pedido->pagamentos()->where('status', 'pendente')->first();

        if (!$pagamento) {
            return back()->with('error', 'Pagamento não encontrado.');
        }

        try {
            DB::beginTransaction();

            // Processar pagamento real com Mercado Pago
            $resultado = $this->processarPagamentoReal($pagamento, $pedido, $request);

            if ($resultado['sucesso']) {
                if (isset($resultado['status']) && $resultado['status'] === 'aprovado') {
                    // Atualizar status do pedido
                    $pedido->update(['status' => 'aprovado']);

                    // Enviar notificação de sucesso
                    $this->enviarNotificacaoPagamento($pedido, 'aprovado');

                    DB::commit();

                    return redirect()->route('pedidos.show', $pedido)
                        ->with('success', 'Pagamento aprovado com sucesso! Seu pedido está sendo processado.');
                } else {
                    // Pagamento pendente (PIX ou Boleto)
                    DB::commit();

                    return redirect()->route('pagamentos.instrucoes', $pedido)
                        ->with('success', 'Pagamento criado com sucesso! Siga as instruções para concluir o pagamento.');
                }
            } else {
                DB::commit();

                return back()->with('error', 'Falha no processamento do pagamento: ' . ($resultado['mensagem'] ?? 'Erro desconhecido'));
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erro ao processar pagamento: ' . $e->getMessage());

            return back()->with('error', 'Erro interno ao processar pagamento. Tente novamente.');
        }
    }

    /**
     * Processar pagamento real com Mercado Pago
     */
    private function processarPagamentoReal(Pagamento $pagamento, Pedido $pedido, Request $request): array
    {
        $tipo = $pagamento->tipo;

        switch ($tipo) {
            case 'pix':
                return $this->mercadoPagoService->criarPix($pagamento, $pedido);

            case 'cartao_credito':
                $dadosCartao = [
                    'token' => $request->input('token'),
                    'payment_method_id' => $request->input('payment_method_id', 'visa'),
                    'cardholder_name' => $request->input('cardholder_name'),
                    'card_number' => $request->input('card_number'),
                    'expiration_month' => $request->input('expiration_month'),
                    'expiration_year' => $request->input('expiration_year'),
                    'security_code' => $request->input('security_code'),
                ];
                $parcelas = (int) $request->input('installments', 1);
                return $this->mercadoPagoService->criarCartaoCredito($pagamento, $pedido, $dadosCartao, $parcelas);

            case 'cartao_debito':
                // Cartão de débito usa o mesmo método do crédito no Mercado Pago
                $dadosCartao = [
                    'token' => $request->input('token'),
                    'payment_method_id' => $request->input('payment_method_id', 'visa'),
                    'cardholder_name' => $request->input('cardholder_name'),
                    'card_number' => $request->input('card_number'),
                    'expiration_month' => $request->input('expiration_month'),
                    'expiration_year' => $request->input('expiration_year'),
                    'security_code' => $request->input('security_code'),
                ];
                return $this->mercadoPagoService->criarCartaoCredito($pagamento, $pedido, $dadosCartao, 1);

            case 'boleto':
                return $this->mercadoPagoService->criarBoleto($pagamento, $pedido);

            default:
                return [
                    'sucesso' => false,
                    'mensagem' => 'Forma de pagamento não suportada.',
                ];
        }
    }


    /**
     * Webhook para notificações de pagamento do Mercado Pago
     */
    public function webhook(Request $request)
    {
        Log::info('Webhook Mercado Pago recebido', $request->all());

        try {
            $dados = $request->all();

            // Processar webhook do Mercado Pago
            $resultado = $this->mercadoPagoService->processarWebhook($dados);

            if ($resultado['sucesso']) {
                // Buscar pagamento atualizado
                if (isset($dados['data']['id'])) {
                    $paymentId = $dados['data']['id'];
                    $pagamento = Pagamento::where('codigo_transacao', $paymentId)->first();

                    if ($pagamento) {
                        $pedido = $pagamento->pedido;

                        // Enviar notificação baseado no status
                        if ($resultado['status'] === 'aprovado') {
                            $this->enviarNotificacaoPagamento($pedido, 'aprovado');
                        } elseif ($resultado['status'] === 'cancelado' || $resultado['status'] === 'falhou') {
                            $this->enviarNotificacaoPagamento($pedido, $resultado['status']);
                        }
                    }
                }

                return response()->json(['success' => true], 200);
            }

            return response()->json(['error' => $resultado['mensagem'] ?? 'Erro ao processar webhook'], 400);
        } catch (\Exception $e) {
            Log::error('Erro no webhook do Mercado Pago: ' . $e->getMessage());
            return response()->json(['error' => 'Erro interno'], 500);
        }
    }

    /**
     * Enviar notificação de pagamento
     */
    private function enviarNotificacaoPagamento(Pedido $pedido, string $status)
    {
        $usuario = $pedido->usuario;

        // Em produção, você enviaria email, SMS, push notification, etc.
        // Por enquanto, vamos apenas logar
        Log::info("Notificação de pagamento enviada para usuário {$usuario->id}: Status {$status}");

        // Aqui você pode implementar:
        // - Envio de email
        // - SMS
        // - Push notification
        // - Notificação no sistema
    }

    /**
     * Mostrar instruções de pagamento
     */
    public function instrucoes(Pedido $pedido)
    {
        // Verificar se o usuário é dono do pedido
        if ($pedido->id_usuario !== Auth::id()) {
            abort(403, 'Acesso negado.');
        }

        $pagamento = $pedido->pagamentos()->latest()->first();

        if (!$pagamento) {
            return back()->with('error', 'Pagamento não encontrado.');
        }

        // Se o pagamento ainda não foi processado, processar agora
        if ($pagamento->status === 'pendente' && !$pagamento->codigo_transacao) {
            try {
                $resultado = $this->processarPagamentoReal($pagamento, $pedido, request());

                if (!$resultado['sucesso']) {
                    return back()->with('error', 'Erro ao gerar pagamento: ' . ($resultado['mensagem'] ?? 'Erro desconhecido'));
                }

                // Recarregar pagamento com dados atualizados
                $pagamento->refresh();

                // Passar dados adicionais para a view
                $dadosPagamento = $resultado;
            } catch (\Exception $e) {
                Log::error('Erro ao processar pagamento para instruções: ' . $e->getMessage());
                return back()->with('error', 'Erro ao processar pagamento. Tente novamente.');
            }
        } else {
            // Buscar dados do pagamento do Mercado Pago se já existe
            if ($pagamento->codigo_transacao) {
                $payment = $this->mercadoPagoService->consultarPagamento($pagamento->codigo_transacao);
                $dadosPagamento = $payment ? $this->extrairDadosPagamento($payment, $pagamento->tipo) : null;
            } else {
                $dadosPagamento = null;
            }
        }

        return view('pagamentos.instrucoes', compact('pedido', 'pagamento', 'dadosPagamento'));
    }

    /**
     * Extrair dados do pagamento para exibição
     */
    private function extrairDadosPagamento($payment, string $tipo): array
    {
        $dados = [
            'payment_id' => $payment->id,
            'status' => $payment->status,
        ];

        if ($tipo === 'pix' && isset($payment->point_of_interaction->transaction_data->qr_code)) {
            $dados['qr_code'] = $payment->point_of_interaction->transaction_data->qr_code;
            $dados['qr_code_base64'] = $payment->point_of_interaction->transaction_data->qr_code_base64 ?? null;
            $dados['ticket_url'] = $payment->point_of_interaction->transaction_data->ticket_url ?? null;
        } elseif ($tipo === 'boleto' && isset($payment->transaction_details->external_resource_url)) {
            $dados['boleto_url'] = $payment->transaction_details->external_resource_url;
            $dados['barcode'] = $payment->transaction_details->net_received_amount ?? null;
            $dados['date_of_expiration'] = $payment->date_of_expiration ?? null;
        }

        return $dados;
    }

    /**
     * Cancelar pagamento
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

            // Buscar pagamento ativo
            $pagamento = $pedido->pagamentos()->where('status', '!=', 'cancelado')->first();

            if ($pagamento && $pagamento->codigo_transacao) {
                // Cancelar no Mercado Pago
                $cancelado = $this->mercadoPagoService->cancelarPagamento($pagamento->codigo_transacao);

                if (!$cancelado) {
                    DB::rollBack();
                    return back()->with('error', 'Erro ao cancelar pagamento no Mercado Pago.');
                }
            }

            // Cancelar pagamentos
            $pedido->pagamentos()->update(['status' => 'cancelado']);

            // Atualizar status do pedido
            $pedido->update(['status' => 'cancelado']);

            // Restaurar estoque
            foreach ($pedido->itens as $item) {
                $item->produto->increment('estoque', $item->quantidade);
            }

            // Enviar notificação
            $this->enviarNotificacaoPagamento($pedido, 'cancelado');

            DB::commit();

            return redirect()->route('pedidos.show', $pedido)
                ->with('success', 'Pagamento cancelado com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erro ao cancelar pagamento: ' . $e->getMessage());

            return back()->with('error', 'Erro ao cancelar pagamento. Tente novamente.');
        }
    }

    /**
     * Reembolsar pagamento
     */
    public function reembolsar(Pedido $pedido)
    {
        // Verificar se o usuário é dono do pedido
        if ($pedido->id_usuario !== Auth::id()) {
            abort(403, 'Acesso negado.');
        }

        // Verificar se pode reembolsar
        if ($pedido->status !== 'entregue') {
            return back()->with('error', 'Este pedido não pode ser reembolsado.');
        }

        try {
            DB::beginTransaction();

            // Buscar pagamento aprovado
            $pagamento = $pedido->pagamentos()->where('status', 'aprovado')->first();

            if (!$pagamento || !$pagamento->codigo_transacao) {
                DB::rollBack();
                return back()->with('error', 'Pagamento não encontrado ou não pode ser reembolsado.');
            }

            // Reembolsar no Mercado Pago
            $resultado = $this->mercadoPagoService->reembolsarPagamento($pagamento->codigo_transacao);

            if (!$resultado['sucesso']) {
                DB::rollBack();
                return back()->with('error', 'Erro ao processar reembolso: ' . ($resultado['mensagem'] ?? 'Erro desconhecido'));
            }

            // Atualizar status do pagamento
            $pagamento->update([
                'status' => 'reembolsado',
                'processado_em' => now(),
            ]);

            // Criar registro de reembolso
            Pagamento::create([
                'id_pedido' => $pedido->id,
                'tipo' => 'reembolso',
                'status' => 'reembolsado',
                'valor' => -$pagamento->valor,
                'referencia_externa' => $resultado['refund_id'] ?? 'REEMB_' . Str::random(8) . '_' . time(),
                'codigo_transacao' => $resultado['refund_id'] ?? null,
                'processado_em' => now(),
            ]);

            // Atualizar status do pedido
            $pedido->update(['status' => 'reembolsado']);

            // Restaurar estoque
            foreach ($pedido->itens as $item) {
                $item->produto->increment('estoque', $item->quantidade);
            }

            // Enviar notificação
            $this->enviarNotificacaoPagamento($pedido, 'reembolsado');

            DB::commit();

            return redirect()->route('pedidos.show', $pedido)
                ->with('success', 'Reembolso processado com sucesso!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erro ao processar reembolso: ' . $e->getMessage());

            return back()->with('error', 'Erro ao processar reembolso. Tente novamente.');
        }
    }
}
