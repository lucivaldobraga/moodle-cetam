# Planejamento, curadoria e acompanhamento

## Criação da sala

O formulário de criação mantém as etapas acessíveis durante a rolagem. A aula ao vivo é a segunda etapa e aparece quando a opção **Aula ao vivo** está marcada. A referência de aula substituída é informada nos dados essenciais.

O planejamento contém tema central, temas por aula, objetos de aprendizagem, metodologia e habilidades socioemocionais opcionais. A opção de geração integral cria uma sala oculta; o professor seleciona apostila, caderno de questões ou ambos. A apostila tem metas de 10, 20 ou 40 páginas. A geração usa o provedor nativo de IA e guarda checkpoints, modelo e tokens; falhas podem ser retomadas sem refazer etapas concluídas.

## Curadoria docente

Abra **Curadoria de IA** nas ferramentas da turma. É possível visualizar materiais nativos, editar páginas e questões com formulários, aprovar, descartar ou registrar pedidos de ajuste. A edição de questões atualiza o caderno correspondente. Os pedidos de ajuste registram a orientação para revisão; não iniciam chamadas pagas automaticamente.

O professor deve revisar conteúdo, adequação pedagógica, contas, gabaritos, linguagem e calendário. As datas iniciais do cronograma gerado são sugestões semanais. O botão de publicação exige que todos os itens tenham decisão e que pelo menos um esteja aprovado. Apenas os aprovados são liberados. Edição nativa de um item aprovado retira esse item de circulação e exige nova aprovação.

## Cronograma e diário

**Cronograma e diário** está nas ferramentas da turma e nos cartões de disciplinas do estudante. O cronograma preserva conteúdo e data planejados. Após a aula, o docente registra data real, conteúdo ministrado, situação e observações internas. O aluno vê o registro público e sua presença; as observações internas são reservadas à equipe. O planejamento também alimenta o calendário do Moodle.

## Secretaria

Na Secretaria Digital, **Segunda chamada e abono de faltas** abre os requerimentos. O aluno escolhe disciplina e atividade, descreve a justificativa e pode anexar até três documentos PDF ou imagens de até 5 MB. A equipe da Secretaria analisa o pedido. O deferimento de segunda chamada cria uma exceção individual no questionário, com prazo escolhido e uma oportunidade adicional quando há limite de tentativas. O abono altera para justificada a presença daquela aula. Solicitação pendente não altera nota ou presença.

## Acompanhamento e anotações

O painel da sala considera apenas a aula e o usuário atual. A conclusão manual permanece abaixo da aula, junto de Anterior e Próxima. A conclusão do curso é consolidada separadamente no painel e no menu lateral. Falha na avaliação não é exibida como aprovação.

As anotações são privadas, por usuário e por aula, com salvamento automático, imagens e exportação Word/PDF. As medições novas de tempo são estimativas de uso em primeiro plano, retidas por 180 dias; não recuperam retroativamente o tempo geral da plataforma e não substituem presença oficial. Atividades nativas incorporadas informam interação sem transmitir texto digitado.

O modo de estudo oferece tela cheia e identifica mudança de aba ou inatividade. O navegador mantém o direito de sair de tela cheia ou trocar de aplicativo; não existe bloqueio absoluto pelo site. A retomada é explícita, sem penalidade automática de nota ou frequência.

## Sala gamificada

A demonstração funcional está em **/course/view.php?id=91**, com três missões, três aulas e três questionários nativos, totalizando 90 XP. Cada aula concluída vale 10 XP; cada desafio aprovado vale 20 XP. A aprovação libera a missão seguinte pelas restrições nativas do Moodle. Reprovação não concede XP. Repetir tentativas não duplica pontos; desmarcar uma conclusão manual remove os pontos correspondentes.

Os níveis Explorador, Aprendiz, Praticante, Resolvedor e Mestre acompanham a proporção dos pontos possíveis. Novas atividades com acompanhamento de conclusão entram no cálculo; o docente pode ajustar os pontos em **Configurar gamificação**. O progresso é individual e deriva dos registros nativos. A visão docente não simula conquistas; na demonstração, **Participar da demonstração** usa matrícula e troca de papel nativa, com opção para retornar ao papel normal. A demonstração não emite certificado acadêmico.

A sala gerada por IA, curso **75**, permanece oculta e com os 27 itens pendentes de revisão humana em **/local/portal/curadoria.php?id=75**. Suas aulas foram reorganizadas sem excluir atividades ou registros de conclusão; o questionário final fica após as aulas. Não confundir esse rascunho com a demonstração pronta. Nenhuma nova geração de IA foi necessária para a demonstração do curso 91.

Teste de geração em 09/12/2026: 41.353 tokens de entrada e 34.849 de saída, incluindo raciocínio conforme a contabilização do provedor instalado. Estimativa de US$ 0,1616985 pelas tarifas de entrada US$ 0,75 e saída US$ 3,75 por milhão do Gemini 3.8 Flash, vigentes na consulta. Não é fatura: franquias, cache, impostos e cobrança efetiva dependem do Google. Fonte: https://aistudio.google.com/docs/pricing#gemini-3.8-flash

O limite original de 10 chamadas por usuário/hora foi restaurado após uma chamada adicional controlada para concluir o teste. Novas gerações de 40 páginas usam lotes de cinco páginas para caber no limite em condições normais.

## BI e responsáveis

A aba **Docentes e IA** do BI de gestão apresenta acessos por período, turmas, criações, gerações e revisão de materiais. A aba de atendimento também separa segunda chamada e abono. Pagamentos usam os registros reais do Moodle, sem somar boletos e PIX demonstrativos.

A administração vincula contas existentes em **Área do responsável → Administrar vínculos**. O papel é atribuído no contexto do estudante, não do curso. O responsável consulta somente alunos vinculados, acompanhamento acadêmico, pagamentos registrados e documentos/requerimentos da Secretaria. Não recebe acesso a anotações privadas, edição, notas internas ou outros estudantes.

## Verificações

O verificador piloto/verificar-fluxo-pedagogico.php usa usuários e turmas fictícias e remove tudo no finally. Cobre criação convencional, gamificação, diário/calendário, conclusão, permissões, segunda chamada, abono e curadoria com revisão de PDF/questões. Executar também piloto/verificar-paineis.php após mudanças no painel. Ambos rodam no contêiner com o usuário www-data.

## Correções e validação de 10/12/2026

Foram corrigidos a ativação da conclusão em novas turmas, o posicionamento do questionário final, a atualização de pontos sem recarregar a página e o cache dos scripts. A geração de certificados ignora turmas ocultas ou com curadoria ainda não publicada. A curadoria valida a seleção completa e grava as decisões em transação. Os vínculos dos responsáveis respeitam a capacidade efetiva, incluindo revogações. O BI separa último login de último acesso.

O verificador **piloto/verificar-gamificacao-real.php** utiliza o mecanismo real de tentativas do Moodle para testar reprovação, aprovação, liberação da missão seguinte, repetição sem duplicação de XP, conclusão final e reversão manual. Também testa o bloqueio da configuração para aluno. Os verificadores de fluxo pedagógico, painéis e privacidade passaram. A conferência visual com aluno temporário validou ganho de XP sem recarregar a página, conquista, modos claro/escuro e largura móvel de 390 px. A conta fictícia foi removida ao terminar.

## Temas das salas e atividades nativas

As salas convencionais e gamificadas compartilham os componentes de leitura, anotações, navegação e conclusão. Os questionários e fóruns incorporados usam classroom-frame.css/js para acompanhar a preferência claro/escuro, inclusive resumos de tentativa, resultados, modais, busca e avisos. As regras globais de components.css excluem esses dois contextos para não impor fundos brancos. O botão nativo Voltar do questionário incorporado é apresentado como Sair, mantendo seu destino nativo. Na demonstração pública, o professor pode testar como aluno diretamente da aula; na prévia docente não se inventam pontos ou conclusões.

## Perfis e ranking da gamificação

Antes de entrar na trilha, o aluno cadastra um apelido único por turma, um emote local e uma cor. O formulário bloqueia nome cadastrado, usuário de acesso e sequências numéricas longas. Isso reduz exposição entre colegas, sem prometer anonimato: a escola mantém o vínculo com a conta, e apelidos reconhecíveis ainda podem identificar o aluno. Não há fotos, e-mails, links de perfil ou identificadores Moodle no ranking. Grupos separados são respeitados; empates compartilham a posição.

Em **Configurar trilha**, o docente personaliza cinco níveis, quatro ranks e seis badges (nome, símbolo, cor, critério e meta). As conquistas usam conclusão e aprovação reais; são recompensas da trilha, distintas das credenciais e badges institucionais nativos do Moodle. O ranking usa XP real e só inclui perfis de alunos com matrícula ativa. O aluno pode editar seu apelido e emote no cartão de progresso. A exclusão do usuário ou da turma remove os perfis correspondentes; exportação e exclusão de dados também integram a API de privacidade.

Validação: **verificar-gamificacao-real.php** cobre o cadastro obrigatório pelo formulário, conclusão, notas e pontos; **verificar-perfis-game.php** cobre unicidade por turma, grupos separados, empates, ausência de identidade Moodle no ranking, personalização e exclusão. Os dois usam dados fictícios e limpam os registros ao terminar.

## Ícones, avatar estilo Memoji e refinamento visual

O seletor de perfil da sala gamificada oferece o **Estúdio de Avatar Memoji** (SVG local seguro gerado no servidor e no cliente por lista fechada de atributos, sem dependências externas), permitindo personalizar tom de pele, 10 estilos de cabelo, 8 cores de cabelo, olhos, expressão, óculos, acessórios/cabeça (fone de ouvido, boné, touca, coroa, estrela, brincos), roupa e tema do cartão, além de botão **Aleatório** e alternância para os ícones clássicos da biblioteca local Lucide 0.468.0 (`piloto/assets/icons/lucide`). A configuração é salva na coluna `avatarconfig` de `local_cetambi_game_profiles` (versão `2026121001` de `local_cetambi`) e integrada à API de privacidade.

O sistema visual compartilhado (`design-tokens.css`, `design-system.css`, `school-workflow.css`, `sala-demo.css`, `game-trail.css` e `local/cetambi/styles.css`) foi unificado: o menu de etapas de criação de turmas voltou a ficar fixo (`position: sticky`) com destaque automático durante a rolagem; o modo foco da sala exibe cronômetro de ausência/inatividade ao trocar de aba ou sair da tela cheia; o painel do estudante consolida quadro de disciplinas, resumo de cronograma/diário e atividades pendentes; o BI docente exibe todas as quantidades (acessos, aulas, gerações e materiais por tipo e situação de revisão).

## Sala refinada e avisos de pausa

As alterações recentes do layout de duas colunas, PDFs incorporados, respostas aninhadas e abas foram preservadas. As abas têm navegação por teclado; a seção atual fica aberta no menu, com acesso rápido ao conteúdo no celular. A conclusão automática agora atualiza o status após avaliações nativas. Avisos de troca de aba, inatividade de três minutos e saída inesperada da tela cheia usam um diálogo com retomada explícita. O aviso de troca de aba aparece ao retornar. Vídeos locais em reprodução e transmissões incorporadas não provocam falsos avisos de inatividade. A pausa altera apenas a estimativa de tempo ativo, sem penalidade automática. Verificação dos estados: node piloto/verificar-avisos-aula.cjs.

## Avatar de corpo inteiro

O editor usa JavaScript e camadas SVG locais para rosto, cabelo, roupas, calças/saia/bermuda, calçados, mochila/bolsa, chapéus e adornos. Corpo inteiro e retrato usam a mesma configuração; o retrato é usado no ranking. Perfis anteriores recebem peças padrão e preservam cabelo e cores. O catálogo é validado no servidor; nenhum SVG ou código enviado pelo aluno é executado. A prévia do navegador foi comparada com a renderização PHP, com resultados idênticos. Verificador: piloto/verificar-avatar-completo.php. Não modifica a fotografia pessoal do perfil Moodle.
