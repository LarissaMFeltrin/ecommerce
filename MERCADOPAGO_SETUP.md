# 🔧 Configuração do Mercado Pago

## 📋 Pré-requisitos

1. Conta no Mercado Pago (https://www.mercadopago.com.br/)
2. Acesso às credenciais de teste ou produção
3. Laravel 12.x
4. PHP 8.2+

## 🔑 Configuração das Credenciais

### 1. Obter Credenciais do Mercado Pago

#### Sandbox (Ambiente de Teste)
1. Acesse: https://www.mercadopago.com.br/developers/panel
2. Crie uma aplicação ou use a aplicação padrão
3. Copie o **Access Token** de teste
4. Copie o **Public Key** de teste

#### Produção
1. Acesse: https://www.mercadopago.com.br/developers/panel
2. Use suas credenciais de produção
3. Copie o **Access Token** de produção
4. Copie o **Public Key** de produção

### 2. Configurar Variáveis de Ambiente

Adicione as seguintes variáveis no arquivo `.env`:

```env
# Mercado Pago
MERCADOPAGO_ACCESS_TOKEN=seu_access_token_aqui
MERCADOPAGO_PUBLIC_KEY=sua_public_key_aqui
MERCADOPAGO_SANDBOX=true
```

**Importante:**
- Use `MERCADOPAGO_SANDBOX=true` para ambiente de teste
- Use `MERCADOPAGO_SANDBOX=false` para produção

### 3. Configurar Webhook

1. Acesse: https://www.mercadopago.com.br/developers/panel
2. Vá em **Configurações** > **Webhooks**
3. Adicione a URL do webhook:
   ```
   https://seudominio.com/webhooks/mercadopago
   ```
4. Selecione os eventos:
   - `payment`
   - `payment.updated`
   - `payment.created`

**Para desenvolvimento local:**
- Use uma ferramenta como **ngrok** para expor sua aplicação local
- Configure a URL do ngrok no painel do Mercado Pago

## 🚀 Funcionalidades Implementadas

### ✅ PIX
- Geração de QR Code PIX
- Código PIX copia e cola
- Consulta de status
- Webhook de confirmação

### ✅ Boleto
- Geração de boleto bancário
- Link para impressão
- Data de vencimento (3 dias)
- Consulta de status
- Webhook de confirmação

### ✅ Cartão de Crédito
- Processamento de cartão
- Parcelamento
- Tokenização de cartão
- Consulta de status
- Webhook de confirmação

### ✅ Cartão de Débito
- Processamento de cartão de débito
- Tokenização de cartão
- Consulta de status
- Webhook de confirmação

### ✅ Reembolsos
- Reembolso total
- Reembolso parcial
- Consulta de status

### ✅ Cancelamentos
- Cancelamento de pagamento
- Restauração de estoque
- Atualização de status

## 🔄 Fluxo de Pagamento

### 1. Cliente cria pedido
- Sistema cria registro de pagamento com status `pendente`
- Redireciona para página de instruções

### 2. Cliente acessa instruções
- Sistema cria pagamento no Mercado Pago
- Exibe QR Code (PIX) ou link (Boleto) ou formulário (Cartão)
- Salva código de transação do Mercado Pago

### 3. Cliente realiza pagamento
- PIX: Cliente paga via app do banco
- Boleto: Cliente imprime e paga
- Cartão: Cliente preenche dados e confirma

### 4. Webhook recebe notificação
- Mercado Pago envia notificação para `/webhooks/mercadopago`
- Sistema atualiza status do pagamento
- Sistema atualiza status do pedido
- Sistema envia notificação para cliente

## 📝 Exemplo de Uso

### Criar Pagamento PIX

```php
use App\Services\MercadoPagoService;
use App\Models\Pagamento;
use App\Models\Pedido;

$mercadoPagoService = new MercadoPagoService();
$pagamento = Pagamento::find(1);
$pedido = Pedido::find(1);

$resultado = $mercadoPagoService->criarPix($pagamento, $pedido);

if ($resultado['sucesso']) {
    $qrCode = $resultado['qr_code'];
    $qrCodeBase64 = $resultado['qr_code_base64'];
    // Exibir QR Code para o cliente
}
```

### Criar Pagamento Boleto

```php
$resultado = $mercadoPagoService->criarBoleto($pagamento, $pedido);

if ($resultado['sucesso']) {
    $boletoUrl = $resultado['boleto_url'];
    // Exibir link do boleto para o cliente
}
```

### Criar Pagamento Cartão

```php
$dadosCartao = [
    'token' => 'token_do_cartao',
    'payment_method_id' => 'visa',
    'cardholder_name' => 'Nome do Portador',
    'installments' => 3, // 3 parcelas
];

$resultado = $mercadoPagoService->criarCartaoCredito($pagamento, $pedido, $dadosCartao, 3);

if ($resultado['sucesso']) {
    if ($resultado['status'] === 'aprovado') {
        // Pagamento aprovado
    }
}
```

## 🔍 Consultar Pagamento

```php
$paymentId = '1234567890';
$payment = $mercadoPagoService->consultarPagamento($paymentId);

if ($payment) {
    $status = $payment->status;
    // approved, pending, rejected, cancelled, refunded
}
```

## 🔄 Processar Webhook

O webhook é processado automaticamente quando o Mercado Pago envia notificações.

**URL do Webhook:**
```
POST /webhooks/mercadopago
```

**Estrutura da notificação:**
```json
{
  "action": "payment.updated",
  "api_version": "v1",
  "data": {
    "id": "1234567890"
  },
  "date_created": "2024-01-01T00:00:00Z",
  "id": 1234567890,
  "live_mode": false,
  "type": "payment",
  "user_id": "123456789"
}
```

## 🛡️ Segurança

### Validação de Webhook

O Mercado Pago envia um header `X-Signature` para validar a autenticidade do webhook. Recomenda-se implementar validação:

```php
// Em produção, validar assinatura do webhook
$signature = $request->header('X-Signature');
$dataId = $request->input('data.id');
$requestId = $request->input('data.id');

// Validar assinatura usando SDK do Mercado Pago
```

### Tokenização de Cartão

**IMPORTANTE:** Nunca armazene dados do cartão diretamente. Use tokenização:

1. Cliente preenche dados do cartão
2. Frontend envia dados para Mercado Pago
3. Mercado Pago retorna um token
4. Backend usa o token para processar pagamento

## 🧪 Testes

### Cartões de Teste

#### Cartão Aprovado
```
Número: 5031 4332 1540 6351
CVV: 123
Validade: 11/25
Nome: APRO
```

#### Cartão Recusado
```
Número: 5031 4332 1540 6351
CVV: 123
Validade: 11/25
Nome: OTHE
```

### PIX de Teste
- Use credenciais de sandbox
- PIX será gerado normalmente
- Use a ferramenta de teste do Mercado Pago para simular pagamento

### Boleto de Teste
- Use credenciais de sandbox
- Boleto será gerado normalmente
- Use a ferramenta de teste do Mercado Pago para simular pagamento

## 📚 Documentação

- **Documentação Oficial:** https://www.mercadopago.com.br/developers/pt/docs
- **SDK PHP:** https://github.com/mercadopago/dx-php
- **API Reference:** https://www.mercadopago.com.br/developers/pt/reference

## ⚠️ Problemas Comuns

### Erro: "Invalid access_token"
- Verifique se o Access Token está correto no `.env`
- Verifique se está usando o token correto (teste ou produção)

### Erro: "Webhook não recebe notificações"
- Verifique se a URL do webhook está correta
- Verifique se a aplicação está acessível publicamente
- Use ngrok para desenvolvimento local

### Erro: "Payment not found"
- Verifique se o código de transação está correto
- Verifique se o pagamento foi criado no Mercado Pago

## 🔧 Migração do Banco de Dados

Execute a migration para adicionar campos necessários:

```bash
php artisan migrate
```

Isso adicionará:
- `codigo_transacao`: Código do pagamento no Mercado Pago
- `processado_em`: Data de processamento
- `data_pagamento`: Data de pagamento
- `empresa_id`: ID da empresa (opcional)

## 📊 Status de Pagamento

### Status Internos
- `pendente`: Aguardando pagamento
- `aprovado`: Pagamento aprovado
- `cancelado`: Pagamento cancelado
- `reembolsado`: Pagamento reembolsado
- `falhou`: Pagamento falhou

### Status do Mercado Pago
- `approved`: Aprovado
- `pending`: Pendente
- `authorized`: Autorizado
- `in_process`: Em processo
- `in_mediation`: Em mediação
- `rejected`: Rejeitado
- `cancelled`: Cancelado
- `refunded`: Reembolsado
- `charged_back`: Chargeback

## 🎯 Próximos Passos

1. ✅ Configurar credenciais no `.env`
2. ✅ Configurar webhook no painel do Mercado Pago
3. ✅ Testar pagamentos em sandbox
4. ⬜ Atualizar views de pagamento com dados reais
5. ⬜ Implementar validação de webhook
6. ⬜ Implementar notificações por email
7. ⬜ Implementar relatórios de pagamento
8. ⬜ Configurar para produção

## 📞 Suporte

- **Mercado Pago Support:** https://www.mercadopago.com.br/developers/pt/support
- **Documentação:** https://www.mercadopago.com.br/developers/pt/docs

---

**Última atualização:** 2024-01-01

