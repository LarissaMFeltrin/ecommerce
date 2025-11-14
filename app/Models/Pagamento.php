<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pagamento extends Model
{
    use HasFactory;

    protected $table = 'pagamentos';

    protected $fillable = [
        'id_pedido',
        'tipo',
        'status',
        'valor',
        'referencia_externa',
        'codigo_transacao',
        'processado_em',
        'data_pagamento',
        'empresa_id',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'processado_em' => 'datetime',
        'data_pagamento' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamentos
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido');
    }

    // Scopes
    public function scopePorEmpresa($query, $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeAprovado($query)
    {
        return $query->where('status', 'aprovado');
    }

    public function scopePendente($query)
    {
        return $query->where('status', 'pendente');
    }

    public function scopeCancelado($query)
    {
        return $query->where('status', 'cancelado');
    }

    public function scopeRecentes($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    // Acessors
    public function getStatusFormatadoAttribute()
    {
        $status = [
            'pendente' => 'Pendente',
            'aprovado' => 'Aprovado',
            'cancelado' => 'Cancelado',
            'reembolsado' => 'Reembolsado'
        ];

        return $status[$this->status] ?? $this->status;
    }

    public function getValorFormatadoAttribute()
    {
        return 'R$ ' . number_format($this->valor, 2, ',', '.');
    }

    public function getTipoFormatadoAttribute()
    {
        $tipos = [
            'pix' => 'PIX',
            'cartao_credito' => 'Cartão de Crédito',
            'cartao_debito' => 'Cartão de Débito',
            'boleto' => 'Boleto',
            'reembolso' => 'Reembolso'
        ];

        return $tipos[$this->tipo] ?? $this->tipo;
    }

    // Alias para compatibilidade
    public function getFormaPagamentoFormatadaAttribute()
    {
        return $this->tipo_formatado;
    }
}
