@extends('layouts.admin')

@section('title', 'Modalidades de Frete')
@section('page-title', 'Modalidades de Frete - ' . $transportadora->nome)
@section('page-subtitle', 'Configure valores, prazos e faixas de CEP para cada modalidade')

@section('content')
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-shipping-fast me-2"></i>
                        Modalidades de Frete - {{ $transportadora->nome }}
                    </h5>
                    <a href="{{ route('admin.transportadoras.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Voltar
                    </a>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Formulário para Nova Modalidade -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">
                                <i class="fas fa-plus me-2"></i>
                                {{ $modalidades->count() > 0 ? 'Adicionar Nova Modalidade' : 'Cadastrar Primeira Modalidade' }}
                            </h6>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.transportadoras.modalidades.store', $transportadora) }}" method="POST">
                                @csrf
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label for="nome" class="form-label">Nome da Modalidade *</label>
                                            <input type="text" class="form-control @error('nome') is-invalid @enderror"
                                                id="nome" name="nome" value="{{ old('nome') }}" required
                                                placeholder="Ex: PAC, SEDEX, Expresso">
                                            @error('nome')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Ex: PAC, SEDEX, Expresso, Econômico</small>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label for="prazo_entrega" class="form-label">Prazo (dias) *</label>
                                            <input type="number" class="form-control @error('prazo_entrega') is-invalid @enderror"
                                                id="prazo_entrega" name="prazo_entrega" value="{{ old('prazo_entrega', 5) }}" 
                                                required min="1">
                                            @error('prazo_entrega')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Dias úteis</small>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label for="valor_base" class="form-label">Valor Base (R$) *</label>
                                            <input type="number" step="0.01" class="form-control @error('valor_base') is-invalid @enderror"
                                                id="valor_base" name="valor_base" value="{{ old('valor_base', '0.00') }}" 
                                                required min="0">
                                            @error('valor_base')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Valor fixo</small>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label for="valor_por_kilo" class="form-label">R$ por Kilo</label>
                                            <input type="number" step="0.01" class="form-control @error('valor_por_kilo') is-invalid @enderror"
                                                id="valor_por_kilo" name="valor_por_kilo" value="{{ old('valor_por_kilo', '0.00') }}" 
                                                min="0">
                                            @error('valor_por_kilo')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Opcional</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="mb-3">
                                                    <label for="faixa_cep_inicio" class="form-label">CEP Início</label>
                                                    <input type="text" class="form-control @error('faixa_cep_inicio') is-invalid @enderror"
                                                        id="faixa_cep_inicio" name="faixa_cep_inicio" value="{{ old('faixa_cep_inicio') }}"
                                                        placeholder="00000000" maxlength="8">
                                                    @error('faixa_cep_inicio')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="mb-3">
                                                    <label for="faixa_cep_fim" class="form-label">CEP Fim</label>
                                                    <input type="text" class="form-control @error('faixa_cep_fim') is-invalid @enderror"
                                                        id="faixa_cep_fim" name="faixa_cep_fim" value="{{ old('faixa_cep_fim') }}"
                                                        placeholder="99999999" maxlength="8">
                                                    @error('faixa_cep_fim')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="ativo" name="ativo" 
                                                {{ old('ativo', true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="ativo">
                                                Modalidade ativa (disponível para uso)
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i> Salvar Modalidade
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Lista de Modalidades -->
                    @if ($modalidades->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Prazo</th>
                                        <th>Valor Base</th>
                                        <th>R$ por Kilo</th>
                                        <th>Faixa de CEP</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($modalidades as $modalidade)
                                        <tr>
                                            <td><strong>{{ $modalidade->nome }}</strong></td>
                                            <td>{{ $modalidade->prazo_entrega }} dia(s) útil(is)</td>
                                            <td>R$ {{ number_format($modalidade->valor_base, 2, ',', '.') }}</td>
                                            <td>R$ {{ number_format($modalidade->valor_por_kilo, 2, ',', '.') }}</td>
                                            <td>
                                                @if ($modalidade->faixa_cep_inicio && $modalidade->faixa_cep_fim)
                                                    {{ $modalidade->faixa_cep_inicio }} - {{ $modalidade->faixa_cep_fim }}
                                                @else
                                                    <span class="text-muted">Qualquer CEP</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($modalidade->ativo)
                                                    <span class="badge bg-success">Ativa</span>
                                                @else
                                                    <span class="badge bg-secondary">Inativa</span>
                                                @endif
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="editarModalidade({{ $modalidade->id }})">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Nenhuma modalidade cadastrada. Use o formulário acima para criar a primeira modalidade.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Card de Ajuda -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-question-circle me-2"></i>
                        Como funciona o cálculo de frete?
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold">Fórmula de Cálculo:</h6>
                            <p class="small">
                                <strong>Frete = Valor Base + (Valor por Kilo × Peso Total)</strong>
                            </p>
                            <p class="small text-muted">
                                Exemplo: Se o valor base for R$ 10,00 e R$ 2,00 por kilo, 
                                e o pedido pesar 3kg:<br>
                                Frete = R$ 10,00 + (R$ 2,00 × 3) = R$ 16,00
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold">Faixa de CEP:</h6>
                            <ul class="small">
                                <li><strong>CEP Início/Fim vazios:</strong> Modalidade disponível para qualquer CEP</li>
                                <li><strong>Com faixa:</strong> Modalidade disponível apenas para CEPs dentro da faixa</li>
                                <li><strong>Exemplo:</strong> CEP Início: 01000000, CEP Fim: 05999999 (apenas São Paulo - SP)</li>
                            </ul>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6 class="fw-bold">Prazo de Entrega:</h6>
                            <p class="small text-muted">
                                O prazo é informado em <strong>dias úteis</strong> e será exibido automaticamente 
                                no checkout quando o cliente selecionar esta modalidade. 
                                Exemplo: Se configurar 5 dias, será exibido "5 dias úteis".
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Máscara para CEP
    document.getElementById('faixa_cep_inicio')?.addEventListener('input', function(e) {
        e.target.value = e.target.value.replace(/\D/g, '');
    });
    document.getElementById('faixa_cep_fim')?.addEventListener('input', function(e) {
        e.target.value = e.target.value.replace(/\D/g, '');
    });

    function editarModalidade(id) {
        // Implementar modal de edição ou redirecionar
        alert('Funcionalidade de edição será implementada em breve. Por enquanto, delete e crie uma nova.');
    }
</script>
@endpush
