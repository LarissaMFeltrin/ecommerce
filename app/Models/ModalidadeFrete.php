<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModalidadeFrete extends Model
{
    use HasFactory;

    protected $table = 'modalidades_frete';

    protected $fillable = [
        'id_transportadora',
        'nome',
        'prazo_entrega',
        'valor_base',
        'valor_por_kilo',
        'faixa_cep_inicio',
        'faixa_cep_fim',
        'ativo',
    ];

    protected $casts = [
        'prazo_entrega' => 'integer',
        'valor_base' => 'decimal:2',
        'valor_por_kilo' => 'decimal:2',
        'ativo' => 'boolean',
    ];

    // Relacionamentos
    public function transportadora()
    {
        return $this->belongsTo(Transportadora::class, 'id_transportadora');
    }

    // Scopes
    public function scopeAtivo($query)
    {
        return $query->where('ativo', true);
    }

    public function scopeParaCep($query, $cep)
    {
        $cepLimpo = preg_replace('/[^0-9]/', '', $cep);
        return $query->where('faixa_cep_inicio', '<=', $cepLimpo)
            ->where('faixa_cep_fim', '>=', $cepLimpo);
    }

    // Métodos
    public function calcularFrete($pesoTotal, $cep = null)
    {
        $frete = $this->valor_base;
        
        // Adicionar valor por kilo se especificado
        if ($this->valor_por_kilo > 0 && $pesoTotal > 0) {
            $frete += ($this->valor_por_kilo * $pesoTotal);
        }

        return max($frete, 0); // Não permite valor negativo
    }

    public function cepValido($cep)
    {
        $cepLimpo = preg_replace('/[^0-9]/', '', $cep);
        
        if (strlen($cepLimpo) != 8) {
            return false;
        }
        
        // Se não há faixas definidas (ambas vazias ou null), aceita qualquer CEP
        if (empty($this->faixa_cep_inicio) && empty($this->faixa_cep_fim)) {
            return true;
        }

        // Se apenas uma faixa está definida, retorna false (configuração inválida)
        if (empty($this->faixa_cep_inicio) || empty($this->faixa_cep_fim)) {
            return false;
        }

        $cepInicio = preg_replace('/[^0-9]/', '', $this->faixa_cep_inicio);
        $cepFim = preg_replace('/[^0-9]/', '', $this->faixa_cep_fim);

        return $cepLimpo >= $cepInicio && $cepLimpo <= $cepFim;
    }

    // Acessors
    public function getPrazoEntregaFormatadoAttribute()
    {
        if ($this->prazo_entrega == 1) {
            return "1 dia útil";
        }
        return "{$this->prazo_entrega} dias úteis";
    }

    public function getValorBaseFormatadoAttribute()
    {
        return 'R$ ' . number_format($this->valor_base, 2, ',', '.');
    }
}
