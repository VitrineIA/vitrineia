/**
 * Termos de Uso e Política de Privacidade.
 * Portados do site da v1 (myvitrineia) e atualizados para Activate, Intelligence e Club.
 * Precisam de revisão jurídica antes do lançamento (spec #23).
 */

export type LegalSection = {
  title: string;
  paragraphs?: string[];
  items?: string[];
  closing?: string[];
};

export type LegalDocument = {
  title: string;
  description: string;
  lastUpdated: string;
  introduction: string;
  sections: LegalSection[];
};

const contactEmail = "contato@vitrineia.app";

export const termsOfUse: LegalDocument = {
  title: "Termos de Uso",
  description: "Condições de acesso e uso da plataforma VitrineIA.",
  lastUpdated: "13 de dezembro de 2026",
  introduction:
    "Estes Termos de Uso regulam o acesso e a utilização da plataforma VitrineIA (vitrineia.app), um serviço de inteligência comercial para e-commerce. Ao acessar ou utilizar nossos serviços, você concorda com os termos e condições aqui estabelecidos.",
  sections: [
    {
      title: "1. Aceitação dos Termos",
      paragraphs: [
        "Ao criar uma conta ou utilizar qualquer funcionalidade da plataforma VitrineIA, você declara ter lido, compreendido e aceito integralmente estes Termos de Uso. Caso não concorde com qualquer disposição, solicitamos que não utilize nossos serviços. A utilização continuada da plataforma após eventuais alterações destes termos implica a aceitação das modificações realizadas.",
      ],
    },
    {
      title: "2. Descrição do Serviço",
      paragraphs: [
        "A VitrineIA é uma plataforma SaaS (Software como Serviço) que usa os dados de clientes e pedidos da loja virtual conectada para oferecer, conforme o produto contratado:",
      ],
      items: [
        "Activate: identificação de oportunidades de recompra e execução de campanhas pelo WhatsApp oficial, dentro das regras autorizadas pelo lojista.",
        "Intelligence: análise de indicadores comerciais, alertas e recomendações, sem disparo de campanhas.",
        "Club: portal de relacionamento da loja, com feed, benefícios e eventos, e avisos aos membros pelo WhatsApp.",
      ],
      closing: [
        'Os serviços são fornecidos mediante assinatura, conforme os planos disponíveis na plataforma. Produtos ainda não lançados podem ser apresentados como "em breve" e não estão disponíveis para contratação até seu lançamento.',
      ],
    },
    {
      title: "3. Contas de Usuário",
      paragraphs: [
        "Para utilizar a VitrineIA, é necessário criar uma conta. Ao fazer isso, você se compromete a:",
      ],
      items: [
        "Fornecer informações verdadeiras, completas e atualizadas durante o cadastro.",
        "Manter a confidencialidade de suas credenciais de acesso.",
        "Notificar imediatamente a VitrineIA em caso de uso não autorizado da sua conta.",
        "Assumir total responsabilidade pelas atividades realizadas em sua conta e pelos membros que convidar para a equipe da loja.",
      ],
    },
    {
      title: "4. Campanhas, Inteligência Artificial e Autorizações",
      paragraphs: [
        "Sugestões de mensagens, ofertas e análises são geradas com apoio de inteligência artificial e dependem das regras que você configura e confirma. Ao ativar o modo automático, você autoriza o envio de campanhas que estejam dentro da política confirmada; no modo manual, cada campanha depende da sua aprovação.",
        "Você é responsável por garantir que as ofertas, descontos e informações autorizadas sejam verdadeiras e que os clientes contatados tenham dado o consentimento exigido pela legislação e pelas regras do WhatsApp. A VitrineIA aplica verificações de consentimento, opt-out, frequência e orçamento, mas não substitui sua responsabilidade como controlador dos dados dos seus clientes.",
        "Resultados exibidos na plataforma, como pedidos e receita atribuídos a campanhas, seguem regras de atribuição informadas no painel e não representam garantia de aumento de vendas.",
      ],
    },
    {
      title: "5. Assinatura, Franquias e Pagamento",
      paragraphs: [
        "Os serviços da VitrineIA são oferecidos mediante planos de assinatura com franquias de uso. Ao contratar um plano, você concorda com os seguintes termos:",
      ],
      items: [
        "Os pagamentos são processados pelo Stripe, nosso provedor de pagamentos.",
        "Cada plano inclui uma franquia mensal; créditos adicionais podem ser adquiridos e só ficam disponíveis após a confirmação do pagamento.",
        "Ao esgotar a franquia e os créditos, as operações pagas são pausadas até a recarga ou a mudança de faixa.",
        "Custos de mensagens do WhatsApp são exibidos antes do envio e consumidos conforme as regras do plano.",
        "As assinaturas são renovadas automaticamente ao final de cada período de cobrança, salvo cancelamento prévio.",
        "Alterações de preço serão comunicadas com antecedência mínima de 30 dias.",
        "O cancelamento pode ser feito a qualquer momento pelo painel. O acesso aos serviços é mantido até o final do período já pago.",
      ],
    },
    {
      title: "6. Uso Aceitável",
      paragraphs: ["Ao utilizar a plataforma VitrineIA, você concorda em não:"],
      items: [
        "Utilizar o serviço para qualquer finalidade ilegal, fraudulenta ou que viole direitos de terceiros.",
        "Enviar spam, conteúdo enganoso ou mensagens a pessoas que não consentiram em recebê-las.",
        "Tentar acessar, modificar ou comprometer a segurança da plataforma ou de outros usuários.",
        "Reproduzir, distribuir ou criar obras derivadas da plataforma sem autorização prévia por escrito.",
      ],
    },
    {
      title: "7. Propriedade Intelectual",
      paragraphs: [
        "Todo o conteúdo, código-fonte, design, marcas, logotipos e demais elementos da plataforma VitrineIA são de propriedade exclusiva da VitrineIA e estão protegidos pelas leis de propriedade intelectual aplicáveis. O uso da plataforma não confere ao usuário qualquer direito de propriedade sobre esses elementos. Os dados e conteúdos inseridos pelo usuário permanecem de sua propriedade, sendo concedida à VitrineIA uma licença limitada para processá-los conforme necessário à prestação dos serviços.",
      ],
    },
    {
      title: "8. Limitação de Responsabilidade",
      paragraphs: [
        "A VitrineIA se esforça para manter a plataforma disponível e funcionando adequadamente. No entanto, não garantimos que o serviço será ininterrupto ou livre de erros. Em nenhuma hipótese a VitrineIA será responsável por:",
      ],
      items: [
        "Danos indiretos, incidentais, especiais ou consequenciais decorrentes do uso ou da impossibilidade de uso do serviço.",
        "Perda de receita, dados ou oportunidades de negócio.",
        "Ações de terceiros, incluindo plataformas de e-commerce e provedores de mensagens, que afetem a disponibilidade ou o funcionamento da plataforma.",
      ],
      closing: [
        "A responsabilidade total da VitrineIA, em qualquer circunstância, será limitada ao valor pago pelo usuário nos últimos 12 meses de assinatura.",
      ],
    },
    {
      title: "9. Rescisão",
      paragraphs: [
        "Você pode encerrar sua conta a qualquer momento pelas configurações da plataforma. A VitrineIA reserva-se o direito de suspender ou encerrar contas que violem estes Termos de Uso, sem prejuízo de outras medidas legais cabíveis. Em caso de rescisão, os dados serão tratados conforme a Política de Privacidade.",
      ],
    },
    {
      title: "10. Legislação Aplicável e Foro",
      paragraphs: [
        "Estes Termos de Uso são regidos pelas leis da República Federativa do Brasil. Quaisquer litígios decorrentes destes termos serão submetidos ao foro da comarca do domicílio da VitrineIA, com exclusão de qualquer outro, por mais privilegiado que seja.",
      ],
    },
    {
      title: "11. Alterações nos Termos",
      paragraphs: [
        "A VitrineIA pode modificar estes Termos de Uso a qualquer momento. As alterações entram em vigor a partir de sua publicação nesta página. O uso continuado dos serviços após a publicação constitui aceitação dos novos termos.",
      ],
    },
    {
      title: "12. Contato",
      paragraphs: [
        `Para dúvidas, sugestões ou solicitações relacionadas a estes Termos de Uso, escreva para ${contactEmail}.`,
      ],
    },
  ],
};

export const privacyPolicy: LegalDocument = {
  title: "Política de Privacidade",
  description: "Como a VitrineIA coleta, usa e protege dados pessoais, conforme a LGPD.",
  lastUpdated: "13 de dezembro de 2026",
  introduction:
    'A VitrineIA ("nós"), operadora da plataforma vitrineia.app, está comprometida com a proteção dos dados pessoais de seus usuários e dos clientes das lojas que usam a plataforma. Esta Política de Privacidade descreve como coletamos, utilizamos, armazenamos e compartilhamos dados pessoais, em conformidade com a Lei Geral de Proteção de Dados (LGPD, Lei nº 13.709/2018) e demais legislações aplicáveis.',
  sections: [
    {
      title: "1. Dados Coletados",
      paragraphs: [
        "Coletamos os seguintes tipos de dados durante a utilização dos nossos serviços:",
      ],
      items: [
        "Dados de identificação dos usuários: nome, e-mail e informações de perfil, incluindo dados básicos da conta Google quando você escolhe entrar com ela.",
        "Dados de pagamento: informações de cobrança processadas pelo Stripe. Não armazenamos dados completos de cartão de crédito em nossos servidores.",
        "Dados de uso: como você interage com a plataforma, incluindo páginas visitadas, funcionalidades utilizadas e horários de acesso.",
        "Dados técnicos: endereço IP, tipo de navegador, sistema operacional e identificadores de dispositivo.",
        "Dados das lojas integradas: produtos, pedidos e clientes da loja virtual conectada (por exemplo, nome, contato e histórico de compras), além de consentimento e opt-out para mensagens, necessários à prestação dos serviços.",
      ],
    },
    {
      title: "2. Papéis no Tratamento",
      paragraphs: [
        "Em relação aos dados dos clientes da loja, o lojista é o controlador e a VitrineIA atua como operadora, tratando esses dados conforme as instruções e regras configuradas pelo lojista. Em relação aos dados dos usuários da plataforma, a VitrineIA é a controladora.",
      ],
    },
    {
      title: "3. Utilização dos Dados",
      paragraphs: ["Utilizamos os dados para as seguintes finalidades:"],
      items: [
        "Fornecer, manter e aprimorar os serviços de inteligência comercial, campanhas e relacionamento.",
        "Identificar oportunidades, gerar sugestões com inteligência artificial e enviar mensagens autorizadas pelo lojista.",
        "Processar pagamentos e gerenciar assinaturas e franquias.",
        "Enviar comunicações relacionadas ao serviço, como notificações de conta e de segurança.",
        "Cumprir obrigações legais e regulatórias.",
      ],
    },
    {
      title: "4. Bases Legais para o Tratamento (LGPD)",
      paragraphs: [
        "O tratamento de dados pessoais é realizado com fundamento nas seguintes bases legais:",
      ],
      items: [
        "Execução de contrato: para a prestação dos serviços contratados.",
        "Consentimento: quando aplicável, mediante manifestação livre, informada e inequívoca, como na adesão ao clube ou no recebimento de mensagens.",
        "Legítimo interesse: para melhoria dos serviços e comunicações relevantes, respeitando os direitos e liberdades fundamentais do titular.",
        "Cumprimento de obrigação legal: quando o tratamento for necessário para atender exigências legais ou regulatórias.",
      ],
    },
    {
      title: "5. Direitos do Titular dos Dados",
      paragraphs: ["Em conformidade com a LGPD, o titular possui os seguintes direitos:"],
      items: [
        "Confirmação da existência de tratamento de dados.",
        "Acesso aos dados pessoais tratados.",
        "Correção de dados incompletos, inexatos ou desatualizados.",
        "Anonimização, bloqueio ou eliminação de dados desnecessários ou excessivos.",
        "Portabilidade dos dados a outro fornecedor de serviço.",
        "Eliminação dos dados tratados com consentimento.",
        "Revogação do consentimento a qualquer momento, incluindo a saída de listas de mensagens (opt-out).",
      ],
      closing: [
        "Clientes de uma loja podem exercer seus direitos diretamente com a loja, que é a controladora; quando a solicitação chegar até nós, encaminharemos à loja responsável.",
      ],
    },
    {
      title: "6. Cookies",
      paragraphs: [
        "Este site e a plataforma usam cookies essenciais para funcionar, por exemplo para manter sua sessão ativa com segurança. Não usamos cookies de publicidade. Caso passemos a usar cookies analíticos ou de marketing, pediremos seu consentimento antes. Você também pode gerenciar cookies nas configurações do seu navegador.",
      ],
    },
    {
      title: "7. Compartilhamento de Dados com Terceiros",
      paragraphs: ["Podemos compartilhar dados pessoais com terceiros nas seguintes situações:"],
      items: [
        "Stripe: para processamento de pagamentos e gestão de assinaturas.",
        "Provedor oficial do WhatsApp: para o envio das mensagens autorizadas pelo lojista.",
        "Provedores de inteligência artificial: para gerar sugestões e análises, enviando apenas os dados necessários à tarefa.",
        "Plataformas de e-commerce integradas, como a Nuvemshop: para sincronizar os dados da loja conectada.",
        "Provedores de infraestrutura: para hospedagem e operação da plataforma.",
        "Autoridades competentes: quando exigido por lei ou ordem judicial.",
      ],
      closing: [
        "Não vendemos, alugamos ou comercializamos dados pessoais com terceiros para fins de marketing.",
      ],
    },
    {
      title: "8. Retenção de Dados",
      paragraphs: [
        "Os dados pessoais são armazenados pelo período necessário à prestação dos serviços contratados e ao cumprimento de obrigações legais. Após o encerramento da conta, os dados poderão ser mantidos por até 5 anos para cumprimento de obrigações fiscais e legais, ou serão anonimizados para fins estatísticos.",
      ],
    },
    {
      title: "9. Transferência Internacional de Dados",
      paragraphs: [
        "Alguns dos nossos prestadores de serviços podem estar localizados fora do Brasil. Nesses casos, a transferência internacional de dados é realizada em conformidade com a LGPD, por meio de cláusulas contratuais específicas ou outros mecanismos previstos em lei.",
      ],
    },
    {
      title: "10. Segurança dos Dados",
      paragraphs: [
        "Adotamos medidas técnicas e organizacionais para proteger os dados pessoais contra acesso não autorizado, destruição, perda, alteração ou qualquer forma de tratamento inadequado, incluindo criptografia em trânsito, isolamento dos dados de cada loja, controle de acesso por permissões e trilha de auditoria.",
      ],
    },
    {
      title: "11. Encarregado de Proteção de Dados (DPO)",
      paragraphs: [
        `Para exercer seus direitos, esclarecer dúvidas ou fazer solicitações relacionadas à proteção de dados, escreva para ${contactEmail}.`,
      ],
    },
    {
      title: "12. Alterações nesta Política",
      paragraphs: [
        "Podemos atualizar esta Política de Privacidade periodicamente. As alterações serão publicadas nesta página com a data de atualização revisada.",
      ],
    },
  ],
};
