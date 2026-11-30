# Implantação de moodleead.com.br

VPS: `187.41.123.58`, Hostinger, Ubuntu 24.04, 2 vCPUs e 8 GB RAM. Diretório: `/srv/moodleead`.

O ambiente usa Docker Compose: Moodle/PHP 8.3, PostgreSQL 17, Caddy com certificado HTTPS automático, cron do Moodle e Mailpit para e-mails de teste. Somente 80/443 são portas públicas do site. O banco não tem porta publicada; aplicação 8080 e caixa de testes 8025 escutam somente no loopback do servidor. O SSH fica limitado ao IP de administração autorizado no UFW, além da exceção interna do terminal web da Hostinger.

## Credenciais e dados

`/srv/moodleead/.env` contém a senha exclusiva do banco online e deve permanecer com permissão 600. Não publicar esse arquivo. A configuração PHP usa variáveis de ambiente. A chave privada SSH permanece no computador do operador, fora deste diretório. Backups e arquivos de importação incluem informações dos usuários e devem permanecer privados.

O domínio deve ter um registro A para `187.41.123.58`. Caddy renova o certificado automaticamente. Não configurar registro AAAA sem um IPv6 válido da VPS. O endereço canônico desta implantação é `https://moodleead.com.br`, sem `www`.

## Migração inicial

1. `exportar.ps1` executado no computador local coloca o piloto em manutenção, para o cron, exporta o banco, o código e os arquivos, e restaura os serviços locais ao terminar. As cópias ficam em `private/snapshot-*`. O código executado no volume Docker é a referência, pois contém plugins e ajustes que não existem apenas na pasta local `moodle`.
2. Transferir os arquivos desta pasta (exceto `private`) para `/srv/moodleead`, e os cinco arquivos do snapshot para `imports`. Não publicar os arquivos de importação em uma pasta web.
3. `bash preparar-servidor.sh` gera a credencial exclusiva do banco e prepara as imagens. Não imprime as credenciais.
4. `bash restaurar.sh` verifica os hashes, importa uma única vez e ajusta o endereço. Uma restauração não deve ser repetida sobre uma instalação com dados existentes.
5. Com o DNS validado, `docker compose up -d --wait` inicia os serviços restantes. Conferir HTTPS, login, cursos, fontes de IA, certificados, BI e cron.

Na migração inicial, o envio foi mantido no Mailpit interno. A produção agora usa o SMTP Brevo, conforme a seção de e-mail abaixo. As chaves criptográficas do Moodle são preservadas em `moodledata/secret`. A migração não altera as senhas dos usuários.

## Operação

Consultar o estado com `docker compose ps` e os registros com `docker compose logs --tail=100 moodle caddy tarefas`. Não executar `docker compose config` sem `--quiet` ao compartilhar saída: variáveis podem revelar credenciais.

Backups consistentes são executados por `moodleead-backup.timer` às 03h de Manaus, com até cinco minutos de atraso aleatório. Durante a cópia, o site fica brevemente em manutenção. As cópias concluídas são mantidas por aproximadamente oito dias no diretório privado `backups`. O timer depende do relógio do servidor correto. Para execução manual, `bash /srv/moodleead/backup.sh`.

Esses backups automáticos estão no mesmo servidor. A cópia inicial também permanece no computador local. Para proteção contínua contra perda da VPS, configurar posteriormente uma cópia automática criptografada para armazenamento externo, com credenciais próprias; a conta de armazenamento ainda precisa ser definida.

O certificado, a base, o código e os arquivos persistem em volumes Docker. Não remover volumes para atualizar serviços. Antes de atualizar imagem ou Moodle, produzir backup e testar em um ambiente separado.

## Refinamento de 06/11/2026

A marca do login usa caminho relativo à instalação para evitar referências ao localhost. A migração também reescreve os campos HTML do núcleo. O arquivo `piloto/refino.scss` complementa `visual.scss` e `login.scss`; as três partes devem ser mantidas ao atualizar o SCSS do Boost.

“Meus cursos” tem o layout nativo `mycourses`, embora o Moodle utilize o mesmo tipo interno `my-index` do painel. Os blocos Informativos e Acesso rápido retornam conteúdo vazio nesse layout. O calendário foi adicionado apenas à subpágina fixa de Meus cursos; certificados permanecem disponíveis.

Biblioteca e Orientações são páginas locais. Como arquivos PHP individuais são montados no contêiner, substituições que troquem o inode exigem `docker compose restart moodle` para atualizar a montagem. Cópias de plugins devem ir também ao volume de código, além da pasta piloto.

Ajustes de notas confirmados pelo responsável: Informática Básica soma somente as quatro avaliações (10 pontos cada), mínimo total 24/40, com o questionário Arquivos e pastas em peso zero. Informática Avançada, cursos 4 e 19, mantém o critério existente de 60/100, agora também configurado no livro de notas. Nenhuma tentativa foi substituída. `verificar-refino.php` valida pesos, totais, mínimos e ausência de recálculo pendente.

A pasta `visual` contém o teste de navegador isolado. As contas são temporárias e suas credenciais ficam somente em arquivo privado; execute a limpeza ao terminar. As imagens e resultados de execução ficam em pastas privadas, fora da raiz pública do site.

## BI: grupos e limpeza visual

A exportação de estudantes inclui a coluna Grupos, com os nomes dos grupos daquela matrícula no curso separados por ` | `. Estudantes sem associação aparecem como Sem grupo. O resultado mantém uma linha por estudante e curso, os filtros e a proteção de células CSV. As associações são carregadas em uma consulta por curso, somente durante a exportação. `verificar-bi-grupos.php` testa grupos múltiplos, ausência de grupo, separadores em nomes e isolamento entre cursos, com dados temporários removidos ao terminar.

O suporte apresenta uma única ação de senha conforme a sessão: alteração para usuários conectados e recuperação para visitantes. Endereços de contato permanecem nos links mailto sem repetição textual. Cabeçalho do painel e blocos possuem espaçamento próprio. O teste visual `visual/refino-suporte-painel.mjs` valida o suporte nas duas situações e a separação geométrica dos Informativos em desktop e mobile.

## Padronização geral e KPIs

O refinamento comum em `piloto/refino.scss` padroniza tipografia, foco de teclado, botões, formulários, avisos, tabelas, paginação e navegação das telas nativas. Os componentes de cursos, acompanhamento, tutor e certificados seguem a mesma paleta. Certificados preserva o contexto de usuário e as verificações originais de acesso e download; avatar e ação de perfil são omitidos somente na apresentação desse cabeçalho.

A Administração do curso é inserida antes de `#page-header`, respeitando a capacidade `local/cetambi:view`. O Progresso permanece antes do conteúdo das unidades. Os KPIs usam ícones e linhas compactas: cadastros/dia, criação de cursos/dia, estimativa diária de tempo por sessão e usuários distintos ativos por hora. As legendas identificam cada janela e medida. Ausência de histórico de sessões permanece identificada; nenhuma variação percentual é simulada. Os seis indicadores de acompanhamento formam três colunas no desktop e duas no celular, com uma coluna em telas abaixo de 360px.

`verificar-bi-historico.php` valida as janelas das séries e o isolamento do recorte vazio. `visual/bi-kpis.mjs` confere a ordem dos painéis, cards, espaçamento e permissões. `visual/refino-geral.mjs` verifica 46 visualizações de telas em desktop/mobile; `visual/acabamento.mjs` confere os ajustes finais de cabeçalho e formulários. Os testes de interface não enviam perguntas à IA nem alteram conteúdos reais.

## E-mail transacional — Brevo

Em 06/11/2026, o domínio moodleead.com.br foi autenticado no Brevo e o Moodle passou a usar smtp-relay.brevo.com:587 com TLS/STARTTLS e autenticação LOGIN. O remetente é naoresponda@moodleead.com.br. O IP da VPS precisou ser autorizado no Brevo para resolver o erro 525 5.7.1 Unauthorized IP address. A chave foi inserida diretamente no Moodle e não deve ser colocada em arquivos de documentação ou saída de diagnóstico. As credenciais ficam nas configurações do banco, incluídas nos backups privados.

O teste autorizado foi aceito pelo servidor SMTP; a confirmação de recebimento cabe ao destinatário. Isso confirma a submissão ao provedor, sem garantir a caixa de entrada. A recuperação de senha nativa usa o mesmo transporte. Notificações adicionais de matrícula, cursos e certificados dependem de suas próprias configurações e regras; a ativação do SMTP não cria esses disparos automaticamente.

O Mailpit continua disponível internamente para testes. Não executar o script de migração inicial sobre a produção para atualizar o SMTP, pois ele redefine o envio para o ambiente de testes.

## Modelos de acompanhamento e marca do login

O catálogo `/local/cetambi/modelos.php` está acessível pelo BI, aba Acessos, e segue as mesmas permissões de visualização dos cursos. Inclui quatro modelos: nunca acessaram, acessaram sem atividades, participaram sem concluir e concluíram sem certificado emitido. O conteúdo usa assunto, corpo e texto do botão configuráveis em Administração do site > Relatórios > Modelos de e-mail do BI, via configurações nativas protegidas por `moodle/site:config`. Não há nova permissão concedida nem migração de esquema.

As variáveis são nome, curso, link da sala, certificados, recuperação e suporte. A prévia usa dados demonstrativos de estudante e permite baixar HTML/texto. Os valores são escapados no HTML e a prévia é isolada em iframe com sandbox. Este catálogo não cria destinatários, filas ou envios automáticos. O modelo de certificado orienta a emissão na sala e a consulta no painel após a emissão.

A imagem atual de marca foi removida de `auth_instructions` e do bootstrap em `piloto/aplicar.php`, sem uma regra CSS que impeça adicionar outra marca futuramente. As marcas das demais telas permanecem. `verificar-modelos.php` verifica os quatro conteúdos, links, escape, editor administrativo e ausência da logo antiga; `visual/modelos.mjs` verifica prévia, download, permissões e responsividade. As contas de teste têm emailstop ativo.

## Modelos visuais a partir das referências HTML

O catálogo foi ampliado para seis modelos: os quatro de acompanhamento anteriores, prazo final e boas-vindas/acesso. O layout usa tabelas, CSS inline, cabeçalho azul com título/subtítulo, ícones PNG próprios hospedados em `/cetam-assets/email-icons`, cartões e botão centralizado. As referências originais foram preservadas apenas em `.deployment/private/email-references`, sem serem executadas ou publicadas.

Assunto, título, subtítulo, mensagem e texto do botão são configuráveis pela administração. No corpo, `## Título` cria cartões e `**texto**` cria destaque. Dados personalizados são escapados no HTML. Os campos `inicio_curso` e `fim_curso` vêm das datas da oferta e são exibidos em America/Manaus. Não foram importadas datas fixas, telefones ou a afirmação de senha igual a CPF dos exemplos. Os links apontam para a própria instalação; os ícones não dependem de sites de terceiros.

A prévia ampliada (`preview=1`) permanece protegida pelas mesmas verificações de acesso do catálogo. `gerar-icones-email.php` reproduz os ícones locais com GD. A verificação confirmou seis modelos, datas dinâmicas, escape, imagens, prévia ampliada, downloads e ausência de exposição ao estudante em desktop e mobile. Nenhum envio foi criado por essa alteração.
