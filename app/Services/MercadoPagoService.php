<?php

namespace App\Services;

use App\Models\Pagamento;
use App\Models\Pedido;
use Illuminate\Support\Facades\Log;
use MercadoPago\SDK;
use MercadoPago\Payment;
use Exception;

class MercadoPagoService
{
    private string $accessToken;
    private bool $isSandbox;

    public function __construct()
    {
        $this->accessToken = config('services.mercadopago.access_token');
        $this->isSandbox = config('services.mercadopago.sandbox', true);

        // Configurar SDK do Mercado Pago
        if ($this->accessToken) {
            SDK::setAccessToken($this->accessToken);
        }

        // Configurar ambiente (sandbox ou produção)
        if ($this->isSandbox) {
            SDK::setRuntimeEnvironments(SDK::LOCAL);
        }
    }

    /**
     * Criar pagamento PIX
     */
    public function criarPix(Pagamento $pagamento, Pedido $pedido): array
    {
        try {
            $payment = new Payment();
            $payment->transaction_amount = (float) $pagamento->valor;
            $payment->description = "Pedido #{$pedido->id} - {$pedido->usuario->nome}";
            $payment->payment_method_id = "pix";
            $payment->payer = [
                "email" => $pedido->usuario->email,
                "first_name" => $pedido->usuario->nome,
                "last_name" => "",
                "identification" => [
                    "type" => "CPF",
                    "number" => $pedido->usuario->cpf ?? "00000000000"
                ]
            ];
            $payment->external_reference = "PED_{$pedido->id}_PAG_{$pagamento->id}";
            $payment->notification_url = route('webhooks.mercadopago');
            $payment->metadata = [
                "pedido_id" => $pedido->id,
                "pagamento_id" => $pagamento->id,
            ];

            $payment->save();

            if ($payment->status === 'pending' && isset($payment->point_of_interaction->transaction_data->qr_code)) {
                $qrCode = $payment->point_of_interaction->transaction_data->qr_code;
                $qrCodeBase64 = $payment->point_of_interaction->transaction_data->qr_code_base64;

                // Atualizar pagamento com dados do Mercado Pago
                $pagamento->update([
                    'codigo_transacao' => $payment->id,
                    'referencia_externa' => $payment->external_reference,
                    'status' => 'pendente',
                ]);

                return [
                    'sucesso' => true,
                    'payment_id' => $payment->id,
                    'qr_code' => $qrCode,
                    'qr_code_base64' => $qrCodeBase64,
                    'ticket_url' => $payment->point_of_interaction->transaction_data->ticket_url ?? null,
                ];
            }

            throw new Exception('Erro ao gerar PIX: ' . ($payment->status_detail ?? 'Status desconhecido'));
        } catch (Exception $e) {
            Log::error('Erro ao criar PIX no Mercado Pago: ' . $e->getMessage());
            return [
                'sucesso' => false,
                'mensagem' => 'Erro ao processar pagamento PIX: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Criar pagamento Boleto
     */
    public function criarBoleto(Pagamento $pagamento, Pedido $pedido): array
    {
        try {
            $payment = new Payment();
            $payment->transaction_amount = (float) $pagamento->valor;
            $payment->description = "Pedido #{$pedido->id} - {$pedido->usuario->nome}";
            $payment->payment_method_id = "bolbradesco"; // Boleto Bradesco
            $payment->payer = [
                "email" => $pedido->usuario->email,
                "first_name" => $pedido->usuario->nome,
                "last_name" => "",
                "identification" => [
                    "type" => "CPF",
                    "number" => $pedido->usuario->cpf ?? "00000000000"
                ],
                "address" => [
                    "zip_code" => preg_replace('/[^0-9]/', '', $pedido->endereco->cep ?? '00000000'),
                    "street_name" => $pedido->endereco->rua ?? '',
                    "street_number" => (string) ($pedido->endereco->numero ?? 0),
                    "neighborhood" => $pedido->endereco->bairro ?? '',
                    "city" => $pedido->endereco->cidade ?? '',
                    "federal_unit" => $pedido->endereco->estado ?? '',
                ]
            ];
            $payment->external_reference = "PED_{$pedido->id}_PAG_{$pagamento->id}";
            $payment->notification_url = route('webhooks.mercadopago');
            $payment->metadata = [
                "pedido_id" => $pedido->id,
                "pagamento_id" => $pagamento->id,
            ];

            // Data de vencimento (3 dias a partir de hoje)
            $payment->date_of_expiration = now()->addDays(3)->format('Y-m-d\TH:i:s.000-03:00');

            $payment->save();

            if ($payment->status === 'pending' && isset($payment->transaction_details->external_resource_url)) {
                // Atualizar pagamento com dados do Mercado Pago
                $pagamento->update([
                    'codigo_transacao' => $payment->id,
                    'referencia_externa' => $payment->external_reference,
                    'status' => 'pendente',
                ]);

                return [
                    'sucesso' => true,
                    'payment_id' => $payment->id,
                    'boleto_url' => $payment->transaction_details->external_resource_url,
                    'barcode' => $payment->transaction_details->net_received_amount ?? null,
                    'date_of_expiration' => $payment->date_of_expiration,
                ];
            }

            throw new Exception('Erro ao gerar Boleto: ' . ($payment->status_detail ?? 'Status desconhecido'));
        } catch (Exception $e) {
            Log::error('Erro ao criar Boleto no Mercado Pago: ' . $e->getMessage());
            return [
                'sucesso' => false,
                'mensagem' => 'Erro ao processar pagamento Boleto: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Criar pagamento com Cartão de Crédito
     */
    public function criarCartaoCredito(Pagamento $pagamento, Pedido $pedido, array $dadosCartao, int $parcelas = 1): array
    {
        try {
            $payment = new Payment();
            $payment->transaction_amount = (float) $pagamento->valor;
            $payment->description = "Pedido #{$pedido->id} - {$pedido->usuario->nome}";
            $payment->payment_method_id = $dadosCartao['payment_method_id'] ?? 'visa';
            $payment->installments = $parcelas;
            $payment->payer = [
                "email" => $pedido->usuario->email,
                "identification" => [
                    "type" => "CPF",
                    "number" => $pedido->usuario->cpf ?? "00000000000"
                ]
            ];

            // Token do cartão (gerado no frontend)
            if (isset($dadosCartao['token'])) {
                $payment->token = $dadosCartao['token'];
            } else {
                // Se não tiver token, usar dados do cartão diretamente (não recomendado em produção)
                $payment->card = [
                    "cardholder" => [
                        "name" => $dadosCartao['cardholder_name'] ?? $pedido->usuario->nome,
                        "identification" => [
                            "type" => "CPF",
                            "number" => $pedido->usuario->cpf ?? "00000000000"
                        ]
                    ],
                    "card_number" => $dadosCartao['card_number'] ?? '',
                    "expiration_month" => (int) ($dadosCartao['expiration_month'] ?? 12),
                    "expiration_year" => (int) ($dadosCartao['expiration_year'] ?? 2025),
                    "security_code" => $dadosCartao['security_code'] ?? '',
                ];
            }

            $payment->external_reference = "PED_{$pedido->id}_PAG_{$pagamento->id}";
            $payment->notification_url = route('webhooks.mercadopago');
            $payment->metadata = [
                "pedido_id" => $pedido->id,
                "pagamento_id" => $pagamento->id,
            ];

            $payment->save();

            // Atualizar pagamento com dados do Mercado Pago
            $pagamento->update([
                'codigo_transacao' => $payment->id,
                'referencia_externa' => $payment->external_reference,
                'status' => $this->mapearStatus($payment->status),
                'processado_em' => now(),
            ]);

            if ($payment->status === 'approved') {
                return [
                    'sucesso' => true,
                    'payment_id' => $payment->id,
                    'status' => 'aprovado',
                    'mensagem' => 'Pagamento aprovado com sucesso!',
                ];
            } elseif ($payment->status === 'pending') {
                return [
                    'sucesso' => true,
                    'payment_id' => $payment->id,
                    'status' => 'pendente',
                    'mensagem' => 'Pagamento pendente de aprovação.',
                ];
            } else {
                return [
                    'sucesso' => false,
                    'payment_id' => $payment->id,
                    'status' => $this->mapearStatus($payment->status),
                    'mensagem' => $payment->status_detail ?? 'Pagamento recusado',
                ];
            }
        } catch (Exception $e) {
            Log::error('Erro ao criar pagamento com cartão no Mercado Pago: ' . $e->getMessage());
            return [
                'sucesso' => false,
                'mensagem' => 'Erro ao processar pagamento: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Consultar status de pagamento
     */
    public function consultarPagamento(string $paymentId): ?Payment
    {
        try {
            $payment = Payment::find_by_id($paymentId);
            return $payment;
        } catch (Exception $e) {
            Log::error('Erro ao consultar pagamento no Mercado Pago: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Processar webhook do Mercado Pago
     */
    public function processarWebhook(array $dados): array
    {
        try {
            if (!isset($dados['data']['id'])) {
                return [
                    'sucesso' => false,
                    'mensagem' => 'ID do pagamento não encontrado',
                ];
            }

            $paymentId = $dados['data']['id'];
            $payment = $this->consultarPagamento($paymentId);

            if (!$payment) {
                return [
                    'sucesso' => false,
                    'mensagem' => 'Pagamento não encontrado',
                ];
            }

            // Buscar pagamento no banco de dados
            $pagamento = Pagamento::where('codigo_transacao', $paymentId)->first();

            if (!$pagamento) {
                return [
                    'sucesso' => false,
                    'mensagem' => 'Pagamento não encontrado no banco de dados',
                ];
            }

            // Atualizar status do pagamento
            $status = $this->mapearStatus($payment->status);
            $pagamento->update([
                'status' => $status,
                'processado_em' => now(),
                'data_pagamento' => $payment->status === 'approved' ? now() : null,
            ]);

            // Atualizar status do pedido
            $pedido = $pagamento->pedido;
            if ($status === 'aprovado' && $pedido->status === 'pendente') {
                $pedido->update(['status' => 'aprovado']);
            } elseif ($status === 'cancelado' || $status === 'falhou') {
                if ($pedido->status === 'aprovado') {
                    // Restaurar estoque
                    foreach ($pedido->itens as $item) {
                        $item->produto->increment('estoque', $item->quantidade);
                    }
                }
                $pedido->update(['status' => 'cancelado']);
            }

            return [
                'sucesso' => true,
                'status' => $status,
                'mensagem' => 'Webhook processado com sucesso',
            ];
        } catch (Exception $e) {
            Log::error('Erro ao processar webhook do Mercado Pago: ' . $e->getMessage());
            return [
                'sucesso' => false,
                'mensagem' => 'Erro ao processar webhook: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Mapear status do Mercado Pago para status interno
     */
    private function mapearStatus(string $statusMercadoPago): string
    {
        return match ($statusMercadoPago) {
            'approved' => 'aprovado',
            'pending' => 'pendente',
            'authorized' => 'pendente',
            'in_process' => 'pendente',
            'in_mediation' => 'pendente',
            'rejected' => 'falhou',
            'cancelled' => 'cancelado',
            'refunded' => 'reembolsado',
            'charged_back' => 'reembolsado',
            default => 'pendente',
        };
    }

    /**
     * Cancelar pagamento
     */
    public function cancelarPagamento(string $paymentId): bool
    {
        try {
            $payment = Payment::find_by_id($paymentId);
            $payment->status = 'cancelled';
            $payment->update();

            return true;
        } catch (Exception $e) {
            Log::error('Erro ao cancelar pagamento no Mercado Pago: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Reembolsar pagamento
     */
    public function reembolsarPagamento(string $paymentId, ?float $amount = null): array
    {
        try {
            $payment = Payment::find_by_id($paymentId);

            if ($amount) {
                // Reembolso parcial
                $refund = $payment->refund($amount);
            } else {
                // Reembolso total
                $refund = $payment->refund();
            }

            return [
                'sucesso' => true,
                'refund_id' => $refund->id ?? null,
                'mensagem' => 'Reembolso processado com sucesso',
            ];
        } catch (Exception $e) {
            Log::error('Erro ao reembolsar pagamento no Mercado Pago: ' . $e->getMessage());
            return [
                'sucesso' => false,
                'mensagem' => 'Erro ao processar reembolso: ' . $e->getMessage(),
            ];
        }
    }
}
