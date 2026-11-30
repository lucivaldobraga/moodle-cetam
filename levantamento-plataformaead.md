# Levantamento da Plataforma EaD do CETAM

Consulta autenticada em 4 de novembro de 2026. Foram verificados o painel, Meus cursos, as salas de Informática Básica e Avançada, a Biblioteca, os espaços Cursista e Tutor, a área de notas, o relatório de conclusão, o calendário e as preferências de notificação. As páginas administrativas de inventário de plugins e de e-mail retornaram HTTP 404 para a conta utilizada.

## O que o aluno consegue usar

| Área | Funcionalidades identificadas | Componentes observados |
| --- | --- | --- |
| Entrada e atendimento | Login por identificação, recuperação de senha, vídeo de primeiro acesso, formulário de suporte, avisos de cookies e links institucionais. | Tema `cetamv5`. A tela de entrada não revela o método interno de autenticação. |
| Painel e navegação | Itens acessados recentemente, linha do tempo, calendário mensal, cartões de atalhos e resumo dos cursos. A navegação inclui Biblioteca, Suporte, Espaço Cursista e Espaço Tutor. | `block_recentlyaccesseditems`, `block_timeline`, `block_calendar_month`, `block_myoverview`. |
| Sala e materiais | Seções por unidade, índice de atividades, páginas de apresentação, roteiro de estudos, arquivos, pastas, links e videotecas. Também há fóruns, glossário e consulta nos espaços de apoio. | `mod_page`, `mod_resource`, `mod_folder`, `mod_url`, `mod_forum`, `mod_glossary`, `mod_choice`. Recursos sob `/local/courseindex/` e `/local/dropdown/` foram referenciados. |
| Notas do aluno | Visão geral de notas por curso e relatório individual no curso. Em Informática Avançada, a sala lista cinco atividades avaliativas e o relatório inclui o total do curso. | `gradereport_overview`, `gradereport_user`, `mod_quiz`. |
| Avaliação da qualidade do curso | Avaliações por estrelas e link para a página de avaliações do curso. Esse recurso registra a opinião sobre o curso e tem finalidade distinta da nota acadêmica. | `tool_courserating`. |
| Progresso e conclusão | Faixa expansível de progresso acadêmico, percentual, divisão entre atividades com e sem nota, indicadores de acesso, dedicação e prazo. O relatório de conclusão lista condições por atividade. | `local_progressao` e relatório de conclusão do Moodle. |
| Plano de aprendizagem | A sala carrega a integração do plano de aprendizagem. A plataforma também carrega os recursos nativos de competências e planos do Moodle. | `local_planodeaprendizagem`, `tool_lp`. A lógica completa do plano personalizado não foi verificada. |
| Avaliação institucional e pesquisa | Formulário de avaliação institucional dentro da sala e link para questionário socioeconômico. | `mod_feedback` e `mod_url`. |
| Certificação | Atividade de Certificado Simples ao final do curso. No backup de Informática Avançada, a atividade exige nota final mínima de 60/100 e conclusão do item obrigatório vinculado. | `mod_simplecertificate`. |
| IA nos cursos | Assistente de IA, retorno aos estudos e links de configurações e fontes do assistente na sala consultada. | `mod_moodleiaassistant`, `mod_moodleiastudies` e `local_moodleia`. Provedor, modelo e permissões administrativas não verificados. |
| Inteligência acadêmica | Link para um painel de BI acadêmico nos recursos da sala. | `local_biacademico`. A presença do link foi confirmada. Os dados e permissões do painel não foram verificados. |
| Acessibilidade e ajuda | Atalho para o conteúdo principal e integração com VLibras. Também foram carregados recursos de privacidade e visitas guiadas do Moodle. | VLibras, `tool_dataprivacy`, `tool_usertours`. |

## E-mail, mensagens e notificações

A tela de preferências apresenta os canais **Web**, **E-mail** e **Móvel**. Foram observadas preferências para avisos de tarefas, fóruns, pesquisas, questionários, inscrições, conclusão de curso, notas, emissão de certificado e novos acessos. Também aparecem registros de provedores de notificações ligados à entrada de e-mail e ao monitoramento de eventos.

| Evidência | Alcance da confirmação |
| --- | --- |
| Canal E-mail nas preferências | A interface oferece o canal de e-mail. Não foi enviado um e-mail de teste. |
| Web e Móvel | Recursos de `message_popup` e `message_airnotifier` foram carregados. |
| Entrada de e-mail e monitoramento | `tool_messageinbound` e `tool_monitor` aparecem como provedores de notificações. Isso não confirma o funcionamento da caixa de entrada ou a existência de regras de monitoramento ativas. |
| Inscrições e atividades | Há provedores registrados de `enrol_manual`, `enrol_self`, `mod_assign`, `mod_feedback`, `mod_forum`, `mod_lesson`, `mod_quiz` e `mod_simplecertificate`. Uma preferência disponível não demonstra que o módulo é usado em todas as salas. |
| Servidor de e-mail | SMTP, fornecedor, porta, remetente, autenticação e entrega dependem da configuração administrativa, que não abriu para a conta consultada. |

## Fontes consultadas

- [Entrada da plataforma](https://plataformaead.cetam.am.gov.br/login/index.php)
- [Painel](https://plataformaead.cetam.am.gov.br/my/)
- [Meus cursos](https://plataformaead.cetam.am.gov.br/my/courses.php)
- [Informática Avançada](https://plataformaead.cetam.am.gov.br/course/view.php?id=452)
- [Informática Básica](https://plataformaead.cetam.am.gov.br/course/view.php?id=543)
- [Notas por curso](https://plataformaead.cetam.am.gov.br/grade/report/overview/index.php)
- [Relatório individual de notas](https://plataformaead.cetam.am.gov.br/grade/report/user/index.php?id=452)
- [Condições de conclusão](https://plataformaead.cetam.am.gov.br/report/progress/index.php?course=452)
- [Avaliações do curso](https://plataformaead.cetam.am.gov.br/admin/tool/courserating/index.php?id=452)
- [Preferências de notificação](https://plataformaead.cetam.am.gov.br/message/notificationpreferences.php)
