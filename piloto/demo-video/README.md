# Sala demonstrativa de videoaulas

A sala é exibida no endereço nativo /course/view.php?id=73. O nome e a visibilidade seguem a configuração atual do curso no Moodle. O endereço local antigo continua como compatibilidade e encaminha à sala nativa.

O layout utiliza Video.js incluído no Moodle. As três aulas são páginas nativas com MP4, capa, legendas VTT e PDF protegidos pelo acesso ao curso. Cada aula possui um fórum nativo, sem assinaturas de e-mail na demonstração. Os comentários são gravados nesse fórum, com validação de sessão e das permissões de participação. A conclusão é manual e registrada pelo Moodle. Retomada do vídeo é armazenada somente no navegador por usuário e aula.

Os vídeos autorais de exemplo têm 40 segundos cada e não possuem narração. O PDF contém exercícios e gabarito em duas páginas.

Para reproduzir os materiais localmente, use gerar-materiais.py com Pillow, ReportLab e imageio-ffmpeg. Saída em output/sala-demo. Esses pacotes não são necessários na VPS.

O script criar-sala.php é exclusivo da CLI. Ele cria somente o curso de idnumber PORTAL-DEMO-VIDEO; não altera cursos reais. Antes de executá-lo, copie os materiais para /tmp/portal-sala-demo-media, com leitura pelo usuário www-data. O manifesto das atividades é armazenado em configuração do plugin por curso. O script não é uma ferramenta geral para converter cursos existentes.

A opção --qa cria contas temporárias de professor e aluno matriculadas somente nesta sala. Uma exceção de visualização do curso oculto é aplicada ao papel aluno somente no contexto desta sala. Execute --cleanupqa para remover as contas e essa exceção após a validação. Credenciais ficam apenas em /tmp/portal-sala-demo-qa.json, com permissão 0600; nunca publique esse arquivo.

Validação realizada: abertura como aluno, Video.js e reprodução do MP4, PDF renderizado nas duas páginas, comentário no fórum, rejeição de CSRF inválido, conclusão manual e layout em tela estreita e desktop. Contas fictícias removidas ao concluir.

## Sala integrada e anotações

O endereço nativo `/course/view.php?id=73` abre diretamente a sala. O professor usa **Editar sala** para acessar a edição nativa com `manage=1`. Páginas, materiais e encontros ao vivo continuam sendo atividades Moodle; a visualização personalizada não substitui suas permissões.

Anotações são privadas por usuário e atividade, nas áreas `lesson_notes` e `lesson_note_images` do contexto do usuário. O editor permite formatação e imagens, salvamento sem recarregar e exportação DOCX/PDF pelo LibreOffice local. As áreas participam da exportação e exclusão de dados pessoais do plugin.

Comentários usam fóruns nativos e envio assíncrono; a lista é atualizada enquanto a página está visível. Encontros Jitsi são incorporados na mesma composição, com autenticação e permissões da integração existente.

O tema claro/escuro inclui o cabeçalho nativo, com tipografia e componentes compartilhados. Em telas estreitas, os painéis laterais se reorganizam e podem ser recolhidos.

## Cadastro de vídeos sem HTML

Na sala, **Adicionar videoaula** abre `sala-video.php`. O professor informa título, seção, um arquivo MP4 ou link/incorporação do YouTube/Vimeo, e descrição opcional. **Editar aula** usa o mesmo formulário, com a opção de manter o vídeo. Links MP4 HTTPS também são aceitos. Apenas provedores reconhecidos podem gerar iframe; códigos colados são normalizados, nunca executados. A reprodução externa depende de o provedor permitir incorporação.

As aulas continuam armazenadas como atividades Moodle com arquivos protegidos em `mod_page/content`. A substituição preserva anexos, restrições e regras de conclusão. Novas videoaulas recebem discussão nativa, sem inscrição automática em e-mails. O formulário respeita o limite de upload do curso e as capacidades do professor.

O menu lateral percorre as seções e atividades reais visíveis do Moodle, incluindo vídeos de outros plugins, arquivos, links e avaliações. Texto e mídia pode ser aberto dentro da composição da sala. Atividades de outros módulos usam seu acesso nativo para preservar funcionalidades e rastreamento próprios. O progresso considera atividades visíveis com acompanhamento habilitado.

Validação: `verificar-editor-video.php` cria e desfaz atividades temporárias, exercita MP4, links/incorporação e preservação de materiais como professor. `verificar-editor-video-web.php` valida formulários, edição nativa redirecionada, conteúdos reais e bloqueio para alunos; requer as contas fictícias da demo.

## Formato nativo Sala Portal EaD

`piloto/format/portal` é um plugin de formato de curso que herda a edição por seções do Moodle. O layout de estudo é renderizado dentro de `course/view.php`; `manage=1` mantém a edição nativa com o seletor de atividades. Páginas, arquivos, provas e plugins de atividade continuam em seus módulos originais. Atividades que precisam do controlador nativo são apresentadas no contexto da sala com `portalframe=1`, preservando permissões e conclusão.

O menu lê as atividades visíveis em ordem de seção, usa ícones por tipo e não repete os fóruns de discussão vinculados às aulas. A conclusão manual fica junto de Anterior/Próxima; a conclusão automática usa os registros nativos. O painel acadêmico mantém atividades com e sem nota, progresso, acessos, estimativa de tempo, prazo e situação. Consultas a outro aluno exigem permissão de relatório e matrícula no curso. Histórico real existente é preservado mesmo quando o usuário também possui papel de gestão.

Os modos de cor abrangem sala, editor, notificações, seletores e atividades incorporadas. O arquivo `classroom-frame.js` aceita mudanças de tema somente do contexto pai na mesma origem.

A integração Jitsi usa JWT obrigatório, sem convidados anônimos. Compartilhe pelo botão **Copiar link da aula**, que usa o Moodle e gera uma autorização individual após o login. Nunca compartilhe tokens de moderador.
