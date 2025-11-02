<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Empresa;

class EmpresaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $empresas = [
            [
                'nome' => 'Casa de Decoração Ltda',
                'razao_social' => 'Casa de Decoração Ltda',
                'cnpj' => '12.345.678/0001-90',
                'inscricao_estadual' => '123456789',
                'email' => 'contato@casadecoracao.com',
                'telefone' => '(11) 99999-9999',
                'site' => 'https://casadecoracao.com',
                'descricao' => 'Especializada em produtos de decoração para casa',
                'logo' => null,
                'cor_primaria' => '#8B4513',
                'cor_secundaria' => '#DEB887',
                'ativo' => true,
            ],
            [
                'nome' => 'Tecnologia Avançada Ltda',
                'razao_social' => 'Tecnologia Avançada Ltda',
                'cnpj' => '98.765.432/0001-10',
                'inscricao_estadual' => '987654321',
                'email' => 'vendas@techstore.com',
                'telefone' => '(21) 88888-8888',
                'site' => 'https://techstore.com',
                'descricao' => 'Loja especializada em produtos de tecnologia',
                'logo' => null,
                'cor_primaria' => '#007BFF',
                'cor_secundaria' => '#6C757D',
                'ativo' => true,
            ],
            [
                'nome' => 'Moda Fashion Ltda',
                'razao_social' => 'Moda Fashion Ltda',
                'cnpj' => '55.444.333/0001-22',
                'inscricao_estadual' => '554443332',
                'email' => 'contato@fashionstore.com',
                'telefone' => '(31) 77777-7777',
                'site' => 'https://fashionstore.com',
                'descricao' => 'Loja de roupas e acessórios da moda',
                'logo' => null,
                'cor_primaria' => '#FF69B4',
                'cor_secundaria' => '#FFC0CB',
                'ativo' => true,
            ],
        ];

        foreach ($empresas as $empresaData) {
            Empresa::create($empresaData);
        }

        $this->command->info('✅ Empresas criadas com sucesso!');
    }
}
