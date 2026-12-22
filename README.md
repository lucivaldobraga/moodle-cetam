# Piloto Moodle

Ambiente local para demonstrar o percurso do aluno com um curso fictício.

Para retomar o desenvolvimento em outro computador, consulte [CONTEXTO.md](CONTEXTO.md).

## Iniciar

Na primeira execução, use o pacote oficial Moodle **5.3.1 ou uma correção posterior da série 5.3**. A versão 5.3 inicial possui falhas de segurança já corrigidas. Obtenha o pacote nos [downloads oficiais](https://download.moodle.org/releases/latest/), confira seu SHA-256 e salve-o como `moodle-5.3.tgz` para manter os comandos abaixo compatíveis. Ele será extraído no volume local do Docker, evitando a lentidão do compartilhamento de milhares de arquivos entre Windows e Linux.

Esses comandos são para uma instalação nova. Para atualizar uma instalação existente, preserve o banco, os arquivos enviados e os plugins, faça backup e execute a atualização do Moodle; não extraia uma versão antiga sobre uma instalação atualizada.

Abra o Docker Desktop e aguarde o motor iniciar. No PowerShell, a partir desta pasta, execute:

```powershell
$pacoteMoodle = (Resolve-Path ./moodle-5.3.tgz).Path
docker compose build moodle
docker volume create --label com.docker.compose.project=moodle-portal --label com.docker.compose.volume=moodlecode moodle-portal_moodlecode
docker run --rm --mount 'type=volume,source=moodle-portal_moodlecode,target=/var/www/html' --mount "type=bind,source=$pacoteMoodle,target=/tmp/moodle-5.3.tgz,readonly" --entrypoint sh portal-ead-moodle:8.3 -ec 'test ! -e /var/www/html/public/version.php && tar -xzf /tmp/moodle-5.3.tgz --strip-components=1 -C /var/www/html'
docker compose up -d moodle correio
```

Abra [o instalador do Moodle](http://localhost:8080/install.php) e selecione **Português (Brasil)**.

| Campo | Valor |
| --- | --- |
| Pasta de dados | `/var/www/moodledata` |
| Tipo de banco | PostgreSQL |
| Servidor do banco | `banco` |
| Nome do banco | `moodle` |
| Usuário do banco | `moodle` |
| Senha do banco | `moodle-piloto-local` |

Crie a conta de administrador durante a instalação. A senha acima pertence ao banco local do piloto.

Instale os plugins próprios no volume de código. Quando usar Simple Certificate ou YouTube com acompanhamento, instale os plugins correspondentes nas revisões listadas abaixo antes de executar a atualização. O script aplica as customizações do YouTube quando encontra o plugin instalado.

```powershell
docker compose exec -T moodle sh /opt/portal-ead/instalar-plugins.sh
docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/upgrade.php --non-interactive
```

Para parar o ambiente preservando os dados, use `docker compose stop`. Para retomá-lo, use `docker compose up -d`.

## Recursos do CETAM Piloto

O [guia de e-mail e BI](piloto/GUIA-EMAIL-BI.md) explica a futura configuração SMTP e as fontes, permissões e limitações das sete abas do BI Acadêmico. O piloto mantém o envio de mensagens restrito ao Mailpit local.

Depois de instalar o Moodle e criar o curso `INFO-BASICA`, aplique as melhorias com:

```powershell
docker compose exec -T -u www-data moodle php /opt/portal-ead/aplicar.php
docker compose exec -T -u www-data moodle php /opt/portal-ead/configurar-design.php
docker compose exec -T -u www-data moodle php /opt/portal-ead/configurar-perfil-cadastro.php
docker compose exec -T -u www-data moodle php /opt/portal-ead/aplicar-redesign.php
docker compose up -d tarefas
```

- **Recuperação de senha.** Use **Esqueceu a senha?** no login. A caixa de entrada de testes fica em http://localhost:8025. O Mailpit captura as mensagens localmente. Para uma implantação, configure o serviço de e-mail institucional.
- **Relatórios.** Em **Administração do site → Relatórios → Relatórios personalizados**, abra **Acompanhamento de turmas**. O relatório usa a fonte Participantes do curso. Defina os públicos autorizados antes de compartilhar.
- **Certificados.** O cartão **Meus certificados** aparece no painel. O PDF de demonstração é gerado no primeiro download após a conclusão e fica armazenado para o aluno. O serviço `tarefas` executa as rotinas de conclusão do Moodle.
- **Tutor.** Abra **Tutor de estudos** dentro de **Informática Básica**. Para habilitar respostas, configure um provedor com a ação de geração de texto em **Administração do site → Geral → Provedores de IA**. A integração usa as páginas visíveis do curso como material de consulta.
- **Simple Certificate.** A atividade original de Informática Avançada foi restaurada na seção **Certificado**. A emissão exige nota final de pelo menos 60 de 100 e a conclusão da pesquisa de feedback. O piloto usa a revisão `1b134e5904aa92dbcce424ba4c2f5fe3698aa4de` do [repositório do plugin](https://github.com/bozoh/moodle-mod_simplecertificate). Para recriar a instalação, instale essa revisão em `public/mod/simplecertificate` e execute `php admin/cli/upgrade.php --non-interactive` antes de restaurar o curso. A versão declara suporte ao Moodle 5.1 e foi testada localmente para gerar o PDF no Moodle 5.3.
- **Certificados no painel.** O bloco local `cetamcerts` lista PDFs já emitidos pelo Simple Certificate para o aluno autenticado. Para recriá-lo, copie `piloto/blocks/cetamcerts` para `public/blocks/cetamcerts` no volume de código, execute a atualização do Moodle e aplique `piloto/aplicar.php`.
- **Painel CETAM.** A barra institucional usa azul CETAM, sem bandeira. Biblioteca, Suporte, Orientações Gerais e Espaço Tutor têm páginas locais. O bloco `cetamquicklinks` gera os atalhos conforme as permissões do usuário; o BI Acadêmico aparece no menu e no card apenas para a equipe autorizada. Para recriá-lo, copie `piloto/blocks/cetamquicklinks` para `public/blocks/cetamquicklinks`, execute a atualização do Moodle e `piloto/atualizar-painel.php`. Esse script corrige o vínculo dos Informativos e do Acesso rápido com todos os painéis pessoais, sem redefinir os demais blocos. As instâncias compartilhadas usam `subpagepattern = NULL`; não devem ser vinculadas ao identificador de um painel individual. `piloto/verificar-paineis.php` verifica o acesso por HTTP com contas temporárias de estudante e gestão, removidas ao final.
- **Progresso acadêmico.** A extensão `local_cetamprogress` mostra, acima das unidades, as atividades concluídas entre as acompanhadas pelo Moodle e a próxima atividade disponível para o aluno. Para recriar a instalação, copie `piloto/local/cetamprogress` para `public/local/cetamprogress`, execute a atualização do Moodle e aplique `piloto/aplicar.php`.
- **YouTube com acompanhamento.** O piloto usa a revisão `f1a9ae8883e9b3f25b9c23ef3d0f0c2e1ff9ab25` do [plugin mod_youtubewpt](https://github.com/willianmano/moodle-mod_youtubewpt). Instale essa revisão em `public/mod/youtubewpt`, copie sobre ela os arquivos de `piloto/youtubewpt/` preservando a estrutura de pastas e execute `php admin/cli/upgrade.php --non-interactive`. Para usar em um curso, adicione uma atividade do módulo, preencha o identificador do vídeo e defina o percentual de visualização nas condições de conclusão. Depois de assistir a 100%, o aluno pode rever o vídeo com a conclusão registrada.

## Reaproveitamento de questões na criação da turma

Na etapa Material inicial e questionário, o professor pode selecionar questões prontas que sua conta tem permissão para visualizar e utilizar. O limite é de 20 questões por turma, somando as digitadas e as reaproveitadas. O banco original permanece preservado e a referência é fixada na versão selecionada. O quiz inicial continua oculto até a revisão do professor. A validação ocorre novamente no servidor antes do vínculo.

O verificador piloto/verificar-reuso-questoes.php cobre reutilização sem duplicar questões, versão fixa, quiz oculto e bloqueio a contas sem permissão. Os dados fictícios são desfeitos ao final da transação.

## Identidade visual e áreas da equipe

A home usa /home. Os acessos da equipe ficam em /acesso/suporte, /acesso/financeiro, /acesso/pedagogico, /acesso/administrativo e /acesso/secretaria. A escolha de uma rota não concede permissões. Cada função Equipe · Setor deve ser atribuída pelo administrador em Usuários > Permissões > Designar funções globais. Não use o papel Gestor para uma pessoa que deve trabalhar apenas no seu setor. Professores e coordenadores recebem suas permissões de curso nas turmas correspondentes.

Após copiar os plugins para o volume de código, execute configurar-design.php pela CLI do Moodle para registrar capacidades, preparar as funções sem atribuir usuários e carregar design-system.css e portal-shell.js. As regras de Apache e Caddy preservam as rotas amigáveis.

Em seguida, aplique o tema compartilhado pelo painel, login e salas.

```powershell
docker compose exec -T -u www-data moodle php /opt/portal-ead/aplicar-redesign.php
```

A home busca as capas cadastradas em **Configurações do curso → Imagem do curso**. Essas imagens são arquivos do Moodle e acompanham os dados do curso na migração.

O BI possui Atendimento e serviços, restrito à gestão global, com solicitações por setor e pagamentos registrados na tabela nativa payments do Moodle, agrupados por moeda. Boletos e PIX demonstrativos não entram nos totais. A resolução de um chamado agenda uma única notificação via tarefa adhoc, com HTML e texto simples. Se o chamado for reaberto antes do envio, a notificação de resolução é cancelada.

verificar-setores.php usa contas e chamados temporários com limpeza em finally. verificar-atendimento-bi.php valida os modelos de e-mail, a fila e os cálculos em transação revertida, sem enviar mensagens nem realizar pagamentos.

## Planejamento pedagógico e curadoria

O fluxo de criação integral com IA, diário de aula, requerimentos da Secretaria, BI docente e consulta de responsáveis está descrito em [piloto/GUIA-FLUXO-PEDAGOGICO.md](piloto/GUIA-FLUXO-PEDAGOGICO.md). O gerador institucional de PDF requer python3-reportlab, incluído nos Dockerfiles do piloto e da hospedagem. Para verificar os fluxos com contas descartáveis, execute piloto/verificar-fluxo-pedagogico.php dentro do contêiner, como www-data.
