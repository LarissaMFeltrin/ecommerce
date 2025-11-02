# Sistema de Cálculo de Frete

## 📍 Onde Configurar

Acesse: **Admin → Transportadoras** no painel administrativo

## 🚚 Como Funciona

### 1. Cadastrar Transportadora
1. Acesse **Admin → Transportadoras**
2. Clique em **"Nova Transportadora"**
3. Preencha os dados:
   - Nome (ex: Correios, Jadlog)
   - CNPJ
   - Telefone
   - E-mail
   - Status (Ativa/Inativa)

### 2. Configurar Modalidades de Frete
1. Na listagem de transportadoras, clique em **"Configurar"** na coluna Modalidades
2. Preencha os dados da modalidade:
   - **Nome:** Ex: PAC, SEDEX, Expresso, Econômico
   - **Prazo de Entrega:** Número de dias úteis (ex: 5, 10, 15)
   - **Valor Base:** Valor fixo em R$ (ex: 10.00, 15.50)
   - **R$ por Kilo:** Valor adicional por cada quilo (ex: 2.50)
   - **CEP Início/Fim:** Faixa de CEPs onde esta modalidade está disponível
   - **Status:** Ativa/Inativa

### 3. Cálculo Automático de Frete

O sistema calcula automaticamente no checkout quando o cliente:
1. Seleciona um endereço de entrega
2. O sistema busca todas as modalidades disponíveis para aquele CEP
3. Calcula o frete com base na fórmula abaixo
4. Exibe as opções ordenadas por prazo (mais rápido primeiro)

## 📐 Fórmula de Cálculo

```
Frete = Valor Base + (Valor por Kilo × Peso Total)
```

### Exemplo Prático:

**Configuração da Modalidade:**
- Nome: PAC
- Prazo: 5 dias úteis
- Valor Base: R$ 10,00
- Valor por Kilo: R$ 2,00

**Pedido:**
- Peso total: 3 kg

**Cálculo:**
```
Frete = R$ 10,00 + (R$ 2,00 × 3)
Frete = R$ 10,00 + R$ 6,00
Frete = R$ 16,00
```

## 🗺️ Faixa de CEP

### Sem Faixa de CEP (Campos Vazios)
- Se deixar **CEP Início** e **CEP Fim** vazios, a modalidade ficará disponível para **qualquer CEP do Brasil**

### Com Faixa de CEP
- Defina uma faixa para limitar onde a modalidade está disponível
- **Exemplo para São Paulo:**
  - CEP Início: `01000000`
  - CEP Fim: `05999999`
  - A modalidade só aparecerá para CEPs entre esses valores

### Exemplos de Faixas por Região:

**São Paulo Capital:**
- Início: `01000000`
- Fim: `05999999`

**Rio de Janeiro Capital:**
- Início: `20000000`
- Fim: `23999999`

**Minas Gerais - Belo Horizonte:**
- Início: `30000000`
- Fim: `31999999`

## ⚙️ Funcionamento no Checkout

1. **Cliente seleciona endereço:**
   - Sistema busca o CEP do endereço

2. **Sistema calcula peso total:**
   - Soma o peso de todos os produtos do carrinho
   - Se produto não tiver peso cadastrado, usa padrão de 0.5kg

3. **Sistema busca modalidades disponíveis:**
   - Filtra modalidades ativas
   - Verifica se o CEP está na faixa configurada
   - Calcula o valor do frete para cada modalidade

4. **Exibe opções ao cliente:**
   - Mostra transportadora, modalidade, prazo e valor
   - Ordena por prazo (mais rápido primeiro)
   - Cliente escolhe a opção desejada

5. **Validação no pedido:**
   - Sistema valida se a modalidade escolhida ainda está válida
   - Recalcula o frete para garantir precisão

## 💡 Dicas Importantes

1. **Valor por Kilo = 0:**
   - Se não quiser cobrar por peso, deixe este campo como `0.00`
   - O frete será apenas o valor base

2. **Prazo de Entrega:**
   - Use dias úteis (exclui finais de semana e feriados)
   - O sistema exibe automaticamente: "5 dias úteis"

3. **Múltiplas Modalidades:**
   - Você pode ter várias modalidades na mesma transportadora
   - Exemplo: PAC (mais barato, mais lento) e SEDEX (mais caro, mais rápido)

4. **Frete Grátis:**
   - Configure no menu **Configurações → Frete Grátis Acima de**
   - Quando o valor do pedido atingir o mínimo, o frete será zerado automaticamente

5. **Transportadora Inativa:**
   - Se desativar uma transportadora, suas modalidades não aparecerão no checkout

6. **Modalidade Inativa:**
   - Modalidades inativas não aparecem nas opções de frete

## 🔧 Exemplo Completo de Configuração

**Transportadora: Correios**

**Modalidade 1 - PAC:**
- Nome: PAC
- Prazo: 10 dias úteis
- Valor Base: R$ 12,00
- Valor por Kilo: R$ 1,50
- CEP Início: (vazio - qualquer CEP)
- CEP Fim: (vazio - qualquer CEP)
- Status: Ativa

**Modalidade 2 - SEDEX:**
- Nome: SEDEX
- Prazo: 3 dias úteis
- Valor Base: R$ 25,00
- Valor por Kilo: R$ 3,00
- CEP Início: (vazio - qualquer CEP)
- CEP Fim: (vazio - qualquer CEP)
- Status: Ativa

**Resultado:**
- Para um pedido de 2kg em qualquer CEP:
  - PAC: R$ 12,00 + (R$ 1,50 × 2) = R$ 15,00 em 10 dias
  - SEDEX: R$ 25,00 + (R$ 3,00 × 2) = R$ 31,00 em 3 dias

O cliente verá ambas as opções no checkout e escolherá a preferida!
