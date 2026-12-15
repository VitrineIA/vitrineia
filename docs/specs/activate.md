# Spec: Activate (MVP de recompra pelo WhatsApp)

- **Status:** Rascunho para revisão (15/12/2026)
- **Origem:** documento de produto no Notion, seções 3, 10 e 13, mais as decisões abaixo
- **Issues:** ainda não criadas. Cada spec `ACT-nn` vira uma issue no GitHub Project, produto Activate

## Objetivo

Encontrar oportunidades de recompra na base da loja e transformá-las em mensagens pelo WhatsApp da própria loja, dentro de regras e de um limite de gastos que o lojista definiu.

## Decisões

| # | Decisão | Situação |
| --- | --- | --- |
| 1 | O lojista conecta o próprio número e **paga as mensagens direto à Meta** | Decidido |
| 2 | O lojista configura um **limite de gastos claro**, e a VitrineIA não envia além dele | Decidido |
| 3 | A VitrineIA atua como **Tech Provider** da Meta e conecta lojas pelo Embedded Signup | Consequência da 1 |
| 4 | Automático é o modo padrão após confirmação explícita; manual é opção | Decidido (Notion) |
| 5 | O MVP tem dois gatilhos: cliente inativo (coletivo) e janela de recompra (individual) | Proposto |
| 6 | A IA redige templates e preenche variáveis; não escreve texto livre no envio | Proposto, por exigência do canal |
| 7 | A política nasce como formulário; a conversa com IA vem por cima | Proposto |
| 8 | A franquia do plano conta **mensagens de campanha enviadas**, não campanhas | Proposto |

## Restrições externas

| Restrição | Efeito no produto |
| --- | --- |
| Fora da janela de 24h, o WhatsApp só aceita template aprovado; a análise pode levar até 24h | Campanha só fica pronta com template aprovado |
| A Meta só permite enviar a quem deu opt-in | Sem consentimento registrado, o cliente é inelegível |
| `accepts_marketing` da Nuvemshop significa aceite de ofertas **por e-mail** e é somente leitura | Não vale como opt-in de WhatsApp |
| Conta nova fala com até 250 pessoas por 24h, somando os números do portfólio na Meta | Campanhas maiores saem em lotes |
| A Meta também limita marketing por consumidor (erro 131049) | Não reenviar antes de 24h; não é falha nossa |
| A cobrança é por mensagem **entregue** e varia por categoria e país | Custo antes do envio é estimativa |
| O pedido da Nuvemshop não documenta UTM nem página de entrada | Atribuição por cliente e cupom, não por link |
| Não há webhook documentado de carrinho abandonado, só consulta | Carrinho fica fora do MVP |
| API Nuvemshop: 2 requisições/s por loja (rajada de 40) e 10.000 itens por consulta | Importação assíncrona, fatiada por período |

**Preço de referência:** cerca de R$ 0,32 por mensagem de marketing no Brasil. O valor vem de provedores, não da tabela oficial, e a Meta anuncia mudança de tarifas para 01/01/2027. Confirmar antes de implementar.

## Módulos propostos

| Bounded context | Responsabilidade |
| --- | --- |
| `Integration` | Conexão com a Nuvemshop, importação, webhooks |
| `Customer` | Clientes, pedidos, consentimento e lista de bloqueio |
| `Messaging` | Conexão WhatsApp, templates, **limites**, envio, status |
| `Activate` | Política, oportunidades, campanhas, atribuição |
| `Billing` | Planos, franquia, Stripe |

Limite de gastos, frequência e opt-out ficam em `Messaging` e `Customer`, não no `Activate`: o Club usará o mesmo número e precisa respeitar os mesmos limites. A divisão deve virar ADR antes da implementação.

## Caminho de um envio

```
Sinal → Oportunidade → Campanha + template aprovado → Política (modo, horário, oferta)
→ Elegibilidade (opt-in, bloqueio, frequência) → Franquia do plano → Reserva no limite de gastos
→ Envio → Status da Meta → Conciliação da reserva → Atribuição
```

Elegibilidade, franquia e limite são verificados **por destinatário, no momento do envio**, e não só na criação da campanha. Qualquer "não" bloqueia e registra o motivo.

---

## ACT-01 · Habilitação da VitrineIA como Tech Provider

**Contexto.** Sem App Review aprovado, não é possível conectar nenhum lojista. Depende da Meta, então começa primeiro.

**Escopo**
- App na Meta, verificação da empresa, App Review e acesso avançado a `whatsapp_business_management` e `whatsapp_business_messaging`.
- Verificação de acesso, que eleva o limite de 10 para 200 lojas novas a cada 7 dias.
- Prova de conceito com um número nosso: conectar, enviar template, receber status e testar a **coexistência** (mesmo número na API e no app WhatsApp Business) no Brasil.
- Confirmar tarifas oficiais em reais e política de opt-in.

**Fora de escopo.** Solution Partner, linha de crédito e revenda de mensagens.

**Critérios de aceite**
- [ ] Permissões aprovadas com acesso avançado.
- [ ] Mensagem enviada de um número de teste e status recebido por webhook.
- [ ] Coexistência no Brasil confirmada ou descartada, com registro em ADR.

## ACT-02 · Conexão Nuvemshop e importação

**Contexto.** Clientes e pedidos são a origem de toda oportunidade. A conexão é compartilhada entre os produtos.

**Escopo**
- OAuth com permissão de leitura de clientes, pedidos e produtos; token criptografado por loja.
- Importação inicial assíncrona, retomável e com progresso visível.
- Webhooks de cliente, pedido e desinstalação, com assinatura verificada, resposta em menos de 3s e processamento em fila.
- Reconciliação periódica, porque webhooks podem repetir ou chegar fora de ordem.
- Webhooks de privacidade: exclusão da loja, exclusão e consulta de dados do cliente.
- Estados: conectada, importando, sincronizada, com erro, desconectada.

**Fora de escopo.** Outras plataformas, carrinho abandonado, navegação no site, criação de cupons.

**Critérios de aceite**
- [ ] Reprocessar o mesmo webhook não duplica nem regride dados.
- [ ] Importação interrompida continua de onde parou e respeita o limite da API.
- [ ] Desinstalar o app pausa campanhas e invalida a conexão.
- [ ] Pedido de exclusão remove ou anonimiza os dados do cliente.

## ACT-03 · Clientes, consentimento e bloqueio

**Contexto.** É o maior risco do produto: a base pode ter muitos inativos e quase nenhum com opt-in de WhatsApp.

**Escopo**
- Lista e perfil: última compra, frequência, valor acumulado, histórico e situação de contato.
- Telefone normalizado em formato internacional; inválidos ficam inelegíveis; duplicados não recebem duas vezes.
- Consentimento de WhatsApp com origem, data, evidência e autor do registro.
- Duas origens no MVP: **importação** pelo lojista com declaração de origem, e **link ou QR code de adesão** que abre conversa com a loja.
- Opt-out por palavra-chave ("SAIR") ou pelo lojista, com efeito imediato em todos os produtos.
- Indicador "X de Y clientes podem receber mensagem" e como aumentar esse número.

**Fora de escopo.** Tratar `accepts_marketing` como opt-in; enviar WhatsApp para pedir consentimento a quem não o deu.

**Critérios de aceite**
- [ ] Cliente sem opt-in nunca chega ao envio, em nenhum modo.
- [ ] Opt-out durante uma campanha impede os envios ainda não realizados.
- [ ] Nova importação não desfaz um opt-out.
- [ ] Todo consentimento mostra origem, data e evidência.

## ACT-04 · Conexão do WhatsApp da loja

**Contexto.** O número e a conta são do lojista; a VitrineIA recebe autorização para enviar por ele.

**Escopo**
- Botão "Conectar WhatsApp" com Embedded Signup; troca do código por token no backend; token criptografado por loja.
- Assinatura dos webhooks e registro do número (o registro não se aplica na coexistência).
- Checklist: número conectado, **forma de pagamento cadastrada na Meta**, limite definido, template aprovado.
- Passo a passo para cadastrar o pagamento no WhatsApp Manager, que fica fora do nosso painel.
- Situação da conexão: qualidade, capacidade diária informada pela Meta, erro de pagamento, acesso revogado.
- Desconectar e reconectar.

**Fora de escopo.** Caixa de entrada completa, vários números por loja, ligações.

**Critérios de aceite**
- [ ] Nenhum token aparece em log, resposta da API ou tela.
- [ ] Um número não pode ser usado por duas lojas ao mesmo tempo.
- [ ] Acesso revogado ou pagamento recusado pausa os envios e avisa o lojista.
- [ ] Nenhuma campanha sai com o checklist incompleto.

## ACT-05 · Limite de gastos e de envio

**Contexto.** A fatura vai para o cartão do lojista. Ele precisa saber, sem ambiguidade, quanto a VitrineIA pode gastar em nome dele.

**O que o lojista configura**

| Limite | Regra |
| --- | --- |
| **Gasto mensal em R$** | Obrigatório, sem valor pré-preenchido. É o limite principal |
| Gasto por campanha em R$ | Opcional; nunca maior que o saldo do mês |
| Mensagens por cliente | Padrão proposto: 1 a cada 14 dias |
| Horário de envio | Padrão proposto: 9h às 20h, no fuso da loja |

**Como aparece**
- Ao digitar R$ 100: "Até R$ 100 por mês, cerca de 310 mensagens". A conta usa a tarifa vigente.
- Painel sempre visível: **usado, reservado e disponível**, com a data de renovação.
- Antes de cada campanha: custo estimado e saldo depois dela.
- Aviso fixo: o limite vale para o que a VitrineIA envia. Mensagens de outras ferramentas na mesma conta não entram, e **a fatura da Meta é a referência final**.

**Como funciona**
- O envio **reserva** o custo estimado antes de chamar a Meta. Sem saldo, não envia.
- Entregue: a reserva vira gasto. Falhou: a reserva é liberada. Sem resposta clara: continua reservada e não há reenvio automático.
- A reserva é atômica: dois processos simultâneos não ultrapassam o limite.
- Tarifas em tabela versionada por país, categoria e vigência. Sem tarifa conhecida, o envio é bloqueado.
- O período é o mês-calendário no fuso da loja; a mensagem conta no mês da reserva. Saldo não acumula.
- Aviso em 80% e em 100%. Em 100%, campanhas pausam e os destinatários restantes ficam pendentes.
- Na virada do mês, campanha pausada por limite **não volta sozinha**: a elegibilidade pode ter mudado, então o lojista confirma.
- Reduzir vale na hora, inclusive para campanhas em andamento. Aumentar pede confirmação com o novo valor.
- A IA não altera limites.
- Proposta de permissão: Owner e Manager podem reduzir e pausar; só Owner pode aumentar.

**Fora de escopo.** Pagar mensagens pelo lojista, aumento automático, ler ou conciliar a fatura da Meta.

**Critérios de aceite**
- [ ] Sem gasto mensal definido, não existe envio.
- [ ] Sob envios concorrentes, usado + reservado nunca passa do limite.
- [ ] Webhook repetido não conta o gasto duas vezes.
- [ ] Campanha maior que o saldo mostra quantas pessoas cabem antes da aprovação.
- [ ] Reduzir abaixo do já usado pausa novos envios e explica o motivo.
- [ ] Toda alteração registra autor, valor anterior, novo valor e data.

## ACT-06 · Templates de mensagem

**Contexto.** O WhatsApp exige texto aprovado. A IA ajuda antes da aprovação, não na hora do envio.

**Escopo**
- Biblioteca inicial por gatilho e rascunho com IA no tom da loja.
- Revisão do lojista, envio para análise da Meta e acompanhamento: em análise, aprovado, rejeitado, pausado, desativado.
- Variáveis com origem verificável (nome, produto, cupom), valor alternativo e pré-visualização.
- Categoria marketing para campanhas de recompra e instrução de saída na mensagem.
- Aviso quando a Meta muda a categoria, porque isso muda o custo.

**Fora de escopo.** Teste A/B, carrossel, catálogo, vários idiomas.

**Critérios de aceite**
- [ ] Só template aprovado pode ser enviado.
- [ ] Template pausado interrompe as campanhas que o usam.
- [ ] Variável sem dado nem alternativa torna o destinatário inelegível.
- [ ] Oferta que não esteja na política é rejeitada pelo backend.

## ACT-07 · Política e modos de autonomia

**Escopo**
- Formulário: modo, gatilhos permitidos, público, exclusões, desconto máximo e ofertas autorizadas. Os limites vêm da ACT-05.
- Cupons informados pelo lojista e já existentes na loja.
- Resumo em linguagem simples e **confirmação explícita** antes do primeiro envio.
- Política versionada; mudança que amplia a autonomia pede nova confirmação.
- **Pausar tudo** em um clique, sempre visível.
- Automático executa dentro da política; manual pede aprovação por campanha.

**Critérios de aceite**
- [ ] Sem política confirmada, nada é enviado.
- [ ] Pausar impede qualquer envio ainda não entregue à Meta.
- [ ] Cada envio aponta para a versão da política que o autorizou.
- [ ] Fora da política: bloqueado ou pendente de aprovação, com motivo.

## ACT-08 · Motor de oportunidades

**Escopo**
- **Cliente inativo (coletivo):** sem comprar há N dias. Padrão de 90, configurável.
- **Janela de recompra (individual):** cliente com 3 ou mais pedidos pagos, perto do próprio intervalo típico entre compras. Critério proposto, a validar com dados reais.
- Avaliação periódica, inicialmente de hora em hora, com regras determinísticas.
- Cartão: motivo, evidência, total de clientes, **elegíveis**, excluídos por motivo e custo estimado.
- A IA explica a oportunidade com os dados calculados; não cria números.
- Oportunidade expira, pode ser dispensada e não reaparece a cada execução.

**Fora de escopo.** Compra única, carrinho, interesse no site, previsão avançada.

**Critérios de aceite**
- [ ] A mesma base e a mesma regra geram sempre o mesmo resultado.
- [ ] Cliente que comprou sai da oportunidade antes do envio.
- [ ] Cliente em duas oportunidades recebe no máximo uma mensagem no período.
- [ ] Pedido cancelado não conta como compra.

## ACT-09 · Campanhas e envio

**Escopo**
- Um único mecanismo para oportunidades individuais e coletivas.
- Estados: rascunho, aguardando aprovação, agendada, enviando, pausada, concluída, cancelada.
- Revisão: mensagem, destinatários, exclusões, custo estimado e saldo restante.
- Envio em lotes, respeitando capacidade da Meta, horário e limites. Campanha grande informa em quantos dias termina.
- Estado por destinatário: pendente, bloqueado, enviado, entregue, lido, falhou, incerto.
- Reprocessar somente falhas comprovadas e ainda elegíveis.
- Trilha de auditoria de cada decisão.

**Critérios de aceite**
- [ ] Ninguém recebe a mesma campanha duas vezes, mesmo com reinício de processo.
- [ ] Resultado incerto não é reenviado automaticamente.
- [ ] Erro 131049 não gera nova tentativa em menos de 24h.
- [ ] Todo destinatário não enviado mostra o motivo.

## ACT-10 · Atribuição e resultados

**Escopo**
- Pedido atribuído quando o **mesmo cliente** compra em até 7 dias após a entrega (janela proposta) ou usa o cupom exclusivo da campanha.
- Cada pedido pertence a uma única campanha: cupom primeiro, depois a última mensagem entregue.
- Só pedidos pagos; cancelamentos e reembolsos são descontados.
- Funil: enviados, entregues, lidos, respostas, pedidos, receita e custo estimado.
- Texto fixo: receita atribuída não prova que a campanha causou a venda.

**Fora de escopo.** Grupo de controle no primeiro corte. Vale reavaliar no piloto, quando houver volume.

**Critérios de aceite**
- [ ] Nenhum pedido é contado em duas campanhas.
- [ ] Cancelamento posterior corrige o resultado.
- [ ] A tela mostra a regra e a janela usadas.

## ACT-11 · Onboarding conversacional

**Escopo**
- Agente no painel (Neuron AI) que pergunta objetivo, gatilhos, público, ofertas e limites, e **preenche a política da ACT-07**.
- Limite de gastos confirmado em campo próprio, nunca deduzido da conversa.
- Formulário sempre disponível como alternativa.

**Fora de escopo.** Conversa com o lojista pelo WhatsApp.

**Critérios de aceite**
- [ ] Sem confirmação na tela de resumo, nada é ativado.
- [ ] Com a IA indisponível, o lojista conclui pelo formulário.
- [ ] Valor inválido é recusado pela mesma validação do formulário.

## ACT-12 · Planos, franquia e Stripe

**Contexto.** O lojista tem dois custos: a **assinatura** (VitrineIA) e as **mensagens** (Meta). A tela e o site precisam separar os dois.

**Escopo**
- Planos de R$ 99, R$ 199 e R$ 399, com as mesmas funcionalidades e franquias diferentes.
- Franquia em mensagens de campanha enviadas por mês; quantidades a definir.
- Assinatura pelo Stripe, webhooks idempotentes e concessão da franquia após o pagamento confirmado.
- Franquia esgotada ou assinatura inadimplente pausa os envios, sem apagar dados.

**Fora de escopo.** Créditos extras e carteira compartilhada. Com a Meta cobrando o lojista, deixam de ser necessários no piloto.

**Critérios de aceite**
- [ ] Webhook duplicado não concede franquia em dobro.
- [ ] O lojista distingue "franquia do plano" de "limite de gastos na Meta".
- [ ] Upgrade libera envios sem alterar o limite de gastos.

---

## Ordem e dependências

| Etapa | Specs | Resultado |
| --- | --- | --- |
| 0 · Destravar | ACT-01 e teste de consentimento com lojas reais | Sabemos se o canal e a base são viáveis |
| 1 · Dados | ACT-02, ACT-03, ACT-08 | Lojista vê oportunidades e quantos são elegíveis |
| 2 · Envio seguro | ACT-04, ACT-05, ACT-06, ACT-07, ACT-09 | Primeira campanha real, com limite |
| 3 · Valor | ACT-10 | Resultado do piloto |
| 4 · Escala | ACT-11, ACT-12 | Onboarding e cobrança self-service |

A etapa 1 não depende da Meta e já serve para demonstração. No piloto, a cobrança pode ser manual.

## Questões em aberto

1. **Consentimento:** que parcela da base tem opt-in de WhatsApp? A importação com declaração do lojista basta juridicamente?
2. **Respostas dos consumidores:** com coexistência, o lojista responde no próprio app. Sem ela, as respostas precisam de uma caixa de entrada nossa, o que aumenta o escopo.
3. **Franquias:** quantas mensagens em cada plano?
4. **Permissões:** confirmar que só Owner aumenta o limite de gastos.
5. **Créditos extras:** o site e o Notion ainda os mencionam. Ajustar os textos se a decisão for mantida.
6. **Padrões:** validar 14 dias entre mensagens, horário de 9h às 20h e janela de 7 dias.

## Referências

- Meta: [Embedded Signup](https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/overview.md), [Tech Provider](https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/onboarding-customers-as-a-tech-provider.md), [limites de envio](https://developers.facebook.com/documentation/business-messaging/whatsapp/messaging-limits.md), [limites por consumidor](https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/marketing-templates/per-user-limits.md), [análise de templates](https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/template-review.md), [cobrança](https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing.md)
- Nuvemshop: [clientes](https://tiendanube.github.io/api-documentation/resources/customer), [pedidos](https://tiendanube.github.io/api-documentation/resources/order), [webhooks](https://tiendanube.github.io/api-documentation/resources/webhook), [autenticação](https://tiendanube.github.io/api-documentation/authentication)
- Preço de referência, não oficial: [Yavendió](https://yavendio.com/br/blog/preco-api-whatsapp-brasil)
