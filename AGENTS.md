# Contexto do projeto Moodle CETAM

Este projeto mantém o piloto do Portal EAD do CETAM em português do Brasil. Ele demonstra o percurso do aluno, da entrada no portal à conclusão do curso e emissão de certificado. A equipe de gestão usa o BI Acadêmico com acesso por perfil.

## Retomada em outro computador

Use o [guia de retomada](CONTEXTO.md) para escolher entre uma instalação local nova, a restauração de um curso e a recuperação de um ambiente completo.

1. Leia [README.md](README.md) para instalar o piloto. Em um clone novo, obtenha o pacote oficial `moodle-5.3.tgz` e coloque-o na raiz antes da primeira extração. O repositório contém as customizações. Os cursos, usuários, arquivos enviados e conclusões de uma instalação existente dependem dos dados do Moodle e do PostgreSQL.
2. Abra o Docker Desktop. Para uma instalação existente, use `docker compose up -d` e confira os serviços com `docker compose ps`. Acesse o Moodle em http://localhost:8080 e o Mailpit em http://localhost:8025. O serviço `tarefas` executa o cron.
3. Em instalação nova, siga a ordem de instalação dos plugins, restauração do curso e aplicação das customizações descrita no README. O script `piloto/aplicar.php` pressupõe a existência do curso de nome breve `INFO-BASICA`. Os backups de curso em formato MBZ ficam fora do Git.

## Onde trabalhar

| Tarefa | Ponto de partida |
| --- | --- |
| Alterar uma página, estilo ou script do portal | Consulte `piloto/`, `piloto/assets/` e os mapeamentos em `compose.yaml`. O Apache serve a instalação do volume `moodlecode`. |
| Alterar o painel, os certificados ou o progresso | Consulte `piloto/blocks/` e `piloto/local/`. Para instalar uma extensão no volume de código, siga o procedimento do README. |
| Revisar relatórios, permissões ou envio de mensagens | Leia [o guia de e-mail e BI](piloto/GUIA-EMAIL-BI.md). O correio do piloto é capturado pelo Mailpit. |
| Entender a referência institucional | Consulte [o levantamento da plataforma](levantamento-plataformaead.md) e os recursos gráficos em `identidade-ebook/`. |

## Verificação do painel

Para manutenção da hospedagem, consulte `.deployment/README.md` no projeto de origem. Ele descreve a instalação em `/srv/moodleead`, o HTTPS com Caddy e a recuperação por snapshot. Publicar código no GitHub e restaurar o ambiente hospedado são operações independentes. Os snapshots contêm dados de usuários e ficam fora do repositório.

Após alterar o painel, valide os perfis de aluno e gestão. No piloto instalado, execute o verificador por HTTP a partir da raiz do repositório.

```powershell
docker compose exec -T -u www-data moodle php /opt/portal-ead/verificar-paineis.php
```

O verificador cria contas temporárias para o teste e as remove ao final. Preserve a visibilidade do BI para a equipe autorizada e a configuração compartilhada dos blocos do painel (`subpagepattern = NULL`). Use `docker compose stop` para encerrar o piloto preservando os volumes.
