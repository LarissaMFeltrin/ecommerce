@extends('layouts.admin')

@section('title', 'Transportadoras')
@section('page-title', 'Gerenciar Transportadoras')
@section('page-subtitle', 'Configure transportadoras e modalidades de frete')

@section('content')
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-truck me-2"></i>
                        Transportadoras Cadastradas
                    </h5>
                    <a href="{{ route('admin.transportadoras.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i> Nova Transportadora
                    </a>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if ($transportadoras->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>CNPJ</th>
                                        <th>Contato</th>
                                        <th>Modalidades</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($transportadoras as $transportadora)
                                        <tr>
                                            <td>
                                                <strong>{{ $transportadora->nome }}</strong>
                                            </td>
                                            <td>{{ $transportadora->cnpj_formatado }}</td>
                                            <td>
                                                <div><i class="fas fa-phone me-1"></i>
                                                    {{ $transportadora->telefone_formatado }}</div>
                                                <div><i class="fas fa-envelope me-1"></i> {{ $transportadora->email }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">{{ $transportadora->modalidades->count() }}
                                                    modalidade(s)</span>
                                                <a href="{{ route('admin.transportadoras.modalidades', $transportadora) }}"
                                                    class="btn btn-sm btn-outline-primary ms-2">
                                                    <i class="fas fa-cog"></i> Configurar
                                                </a>
                                            </td>
                                            <td>
                                                @if ($transportadora->ativo)
                                                    <span class="badge bg-success">Ativa</span>
                                                @else
                                                    <span class="badge bg-secondary">Inativa</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.transportadoras.edit', $transportadora) }}"
                                                        class="btn btn-sm btn-outline-primary" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-truck text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3">Nenhuma transportadora cadastrada</p>
                            <a href="{{ route('admin.transportadoras.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Cadastrar Primeira Transportadora
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Informações sobre o sistema de frete -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Como funciona?
                    </h6>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold">Sistema de Cálculo de Frete</h6>
                    <p class="small text-muted mb-3">
                        O cálculo de frete é feito automaticamente com base em:
                    </p>
                    <ul class="small">
                        <li><strong>CEP de destino:</strong> Verifica se está dentro da faixa configurada</li>
                        <li><strong>Peso total:</strong> Soma do peso de todos os itens do carrinho</li>
                        <li><strong>Valor base:</strong> Valor fixo da modalidade</li>
                        <li><strong>Valor por kilo:</strong> Multiplicado pelo peso total</li>
                    </ul>

                    <h6 class="fw-bold mt-4">Prazo de Entrega</h6>
                    <p class="small text-muted">
                        O prazo é definido em dias úteis para cada modalidade de frete.
                        É exibido automaticamente no checkout.
                    </p>

                    <h6 class="fw-bold mt-4">Faixa de CEP</h6>
                    <p class="small text-muted">
                        Configure faixas de CEP (início e fim) para limitar onde cada
                        modalidade está disponível. Deixe em branco para aceitar qualquer CEP.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
