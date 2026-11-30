# E-mail e indicadores do CETAM Piloto

## Envio de e-mail

O Moodle envia recuperação de senha e notificações pelo seu recurso SMTP nativo. Não é necessário instalar outro plugin nem manter um servidor de e-mail próprio.

Minha recomendação para produção é solicitar primeiro um relay SMTP institucional à equipe de TI do CETAM. Ele precisa autorizar o Moodle e o remetente definido para o ambiente. Se esse serviço não existir, um provedor transacional com interface SMTP, como Amazon SES, é uma alternativa. A contratação e a conta devem pertencer à instituição. O domínio do e-mail não precisa ser igual ao domínio do site, mas o remetente deve ser autorizado e autenticado.

O piloto continua usando `correio:1025` (Mailpit). As mensagens ficam na [caixa de testes](http://localhost:8025) e não chegam às caixas reais dos estudantes. Nenhuma credencial SMTP externa foi configurada neste trabalho.

### Preparação para produção

1. Definir o domínio público HTTPS da plataforma. O link de recuperação usa esse endereço; `localhost:8080` só funciona no computador local.
2. Definir um remetente autorizado e uma caixa de suporte acompanhada pela equipe. O remetente automático e o endereço para respostas podem ser distintos.
3. Obter com o serviço SMTP: servidor, porta, tipo de segurança, método de autenticação, usuário e credencial de envio. Usar a porta e o TLS exigidos pelo provedor; normalmente 587 com STARTTLS ou 465 com TLS implícito. Preencher a credencial diretamente na administração do Moodle, sem colocá-la neste repositório.
4. A equipe responsável pelo DNS deve publicar a autenticação indicada pelo serviço: SPF e DKIM e uma política DMARC alinhada. Não criar um segundo registro SPF independente no mesmo domínio; integrar os serviços autorizados ao registro existente. Os valores exatos dependem do provedor.
5. No Amazon SES, verificar a identidade de envio, usar credenciais SMTP da região escolhida e solicitar acesso de produção quando necessário. As credenciais SMTP são diferentes das chaves normais da AWS. Conferir quotas e limites antes do lançamento.
6. Em **Administração do site → Servidor → E-mail → Configuração de saída de e-mail**, cadastrar os dados do serviço e o remetente. [Abrir configuração local](http://localhost:8080/admin/settings.php?section=outgoingmailconfig).
7. Usar [Teste de configuração de saída de e-mail](http://localhost:8080/admin/testoutgoingmailconf.php), com destinatários de teste autorizados. Depois testar o fluxo de recuperação completo: chegada da mensagem, abertura do endereço público, redefinição e rejeição da reutilização do mesmo token.
8. Manter as tarefas agendadas do Moodle ativas para notificações e limpeza de registros. Monitorar falhas de envio, devoluções, reclamações e limites do serviço. Aceitação SMTP não comprova entrega na caixa de entrada. A confirmação de entrega/devolução exigirá integrar os eventos do provedor escolhido.

Não há necessidade de contratar uma caixa de e-mail para cada aluno para enviar notificações: o Moodle envia para os endereços já cadastrados. O dimensionamento deve considerar destinatários, avisos de fóruns e picos de recuperação, além do número de matrículas. Evitar usar uma conta pessoal de e-mail como serviço institucional de produção.

Documentação oficial: [Configuração de e-mail do Moodle](https://docs.moodle.org/405/en/Mail_configuration), [SMTP do Amazon SES](https://docs.aws.amazon.com/ses/latest/dg/send-email-smtp.html), [Acesso de produção do SES](https://docs.aws.amazon.com/ses/latest/dg/request-production-access.html).

## Fontes e definições do BI

O próprio plugin `local_cetambi` agora organiza sete abas, usando dados nativos e coleta complementar. Não foi instalado um serviço externo de analytics.

| Aba | Fonte e interpretação |
| --- | --- |
| Geral | Contas ativas; quando filtrado por curso/categoria, estudantes distintos. Cursos ativos são visíveis, iniciados e sem data de término vencida. Online considera atividade recente. Tempo é uma estimativa por sessões de logs web, com intervalo máximo de 20 minutos entre eventos; não mede atenção. |
| Acessos | Matrículas, acessos, participações, notas, conclusão oficial e PDFs emitidos pelo Simple Certificate. Mantém os critérios anteriores e a exportação CSV. |
| Engajamento | Aberturas de curso nos logs. Gráfico mensal fixo de 12 meses; ranking no período escolhido. Risco indica matrícula sem conclusão, com acesso anterior, sem acesso recente pelo limite escolhido. Não é uma previsão de evasão. |
| Cursos | Catálogo dos cursos permitidos, inscrições de estudantes e conclusão oficial por matrícula; status derivado da visibilidade e das datas. As ações de configuração exigem permissão para editar o curso. |
| Segurança | Checagens nativas de segurança do Moodle e eventos de falha de login. Não substitui auditoria de infraestrutura nem pesquisa de vulnerabilidades. Não produz um percentual fictício de segurança. A sondagem HTTP de caminhos públicos é marcada como não verificada em localhost. |
| Recuperação de senhas | Auditoria do formulário local desde a ativação: processamento, aceitação SMTP, falha, conta indisponível, link já solicitado e uso confirmado pelo fluxo nativo de redefinição. Aceitação SMTP não comprova entrega. Pendentes são solicitações que ainda não terminaram de processar; não constituem fila automática de reenvio. |
| Dispositivos | Categorias de dispositivo e sistema operacional inferidas do navegador desde a ativação. Um registro por usuário/dispositivo/sistema/hora. São observações de navegação, não aparelhos físicos únicos. Modo computador e agentes modificados podem causar classificação imprecisa. |

As três abas operacionais (Segurança, Recuperação e Dispositivos) exigem `local/cetambi:site` no contexto do sistema, concedida por padrão à gestão. Tutores com acesso apenas a um curso continuam limitados às abas acadêmicas dos cursos autorizados. Estudantes não acessam o BI. Acesso à exportação depende também de `local/cetambi:export` em cada curso.

Histórico novo: retenção de 180 dias, limpeza diária pelo cron e integração à API de privacidade do Moodle. Não são armazenados valores de tokens, senhas, IPs nem o texto completo do navegador. Dados históricos ausentes não são reconstruídos. As datas dos gráficos seguem o fuso horário configurado no Moodle para o usuário. Remoção dos logs nativos reduz o histórico dos indicadores que dependem deles.

Reimplantação: copiar `piloto/local/cetambi` para `public/local/cetambi` no volume do Moodle e executar a atualização por linha de comando. O formulário `piloto/recuperar.php` já está montado no ambiente Docker. A atualização cria as tabelas, a permissão e a tarefa de limpeza. Para testes de navegação, usar `piloto/verificar-paineis.php`.
