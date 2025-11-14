@extends('layouts.admin')

@section('title', 'Editar Transportadora')
@section('page-title', 'Editar Transportadora')
@section('page-subtitle', 'Atualize os dados da transportadora')

@section('content')
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-truck me-2"></i>
                        Dados da Transportadora
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.transportadoras.update', $transportadora) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="nome" class="form-label">Nome da Transportadora *</label>
                            <input type="text" class="form-control @error('nome') is-invalid @enderror"
                                id="nome" name="nome" value="{{ old('nome', $transportadora->nome) }}" required>
                            @error('nome')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="cnpj" class="form-label">CNPJ *</label>
                                    <input type="text" class="form-control @error('cnpj') is-invalid @enderror"
                                        id="cnpj" name="cnpj" value="{{ old('cnpj', $transportadora->cnpj_formatado) }}" required
                                        maxlength="18">
                                    @error('cnpj')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefone" class="form-label">Telefone *</label>
                                    <input type="text" class="form-control @error('telefone') is-invalid @enderror"
                                        id="telefone" name="telefone" value="{{ old('telefone', $transportadora->telefone_formatado) }}" required>
                                    @error('telefone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">E-mail *</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                id="email" name="email" value="{{ old('email', $transportadora->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="ativo" name="ativo" 
                                    {{ old('ativo', $transportadora->ativo) ? 'checked' : '' }}>
                                <label class="form-check-label" for="ativo">
                                    Transportadora ativa (disponível para uso)
                                </label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('admin.transportadoras.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Voltar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Atualizar Transportadora
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-cog me-2"></i>
                        Ações Rápidas
                    </h6>
                </div>
                <div class="card-body">
                    <a href="{{ route('admin.transportadoras.modalidades', $transportadora) }}" 
                       class="btn btn-outline-primary w-100 mb-2">
                        <i class="fas fa-cog me-1"></i> Configurar Modalidades de Frete
                    </a>
                    <p class="small text-muted mt-3">
                        Configure as modalidades de frete (PAC, SEDEX, etc.) e defina valores, 
                        prazos e faixas de CEP para cada uma.
                    </p>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Máscara para CNPJ
        document.getElementById('cnpj').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 14) {
                value = value.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2}).*/, '$1.$2.$3/$4-$5');
            }
            e.target.value = value;
        });

        // Máscara para telefone
        document.getElementById('telefone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                if (value.length <= 10) {
                    value = value.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
                } else {
                    value = value.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
                }
            }
            e.target.value = value;
        });
    </script>
    @endpush
@endsection
