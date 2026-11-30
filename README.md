# Piloto Moodle

Ambiente local para demonstrar o percurso do aluno com um curso fictício.

## Iniciar

Na primeira execução, o pacote oficial `moodle-5.3.tgz` precisa ser extraído no volume local do Docker. Isso evita a lentidão do compartilhamento de milhares de arquivos entre Windows e Linux.

Abra o Docker Desktop e aguarde o motor iniciar. No PowerShell, a partir desta pasta, execute:

```powershell
docker compose run --rm --no-deps --volume "${PWD}/moodle-5.3.tgz:/tmp/moodle-5.3.tgz:ro" --entrypoint tar moodle -xzf /tmp/moodle-5.3.tgz --strip-components=1 -C /var/www/html
docker compose up -d
```

Abra http://localhost:8080 e selecione **Português (Brasil)** no instalador.

| Campo | Valor |
| --- | --- |
| Pasta de dados | `/var/www/moodledata` |
| Tipo de banco | PostgreSQL |
| Servidor do banco | `banco` |
| Nome do banco | `moodle` |
| Usuário do banco | `moodle` |
| Senha do banco | `moodle-piloto-local` |

Crie a conta de administrador durante a instalação. A senha acima pertence ao banco local do piloto.

Para parar o ambiente preservando os dados, use `docker compose stop`. Para retomá-lo, use `docker compose up -d`.

## Recursos do CETAM Piloto

O [guia de e-mail e BI](piloto/GUIA-EMAIL-BI.md) explica a futura configuração SMTP e as fontes, permissões e limitações das sete abas do BI Acadêmico. O piloto mantém o envio de mensagens restrito ao Mailpit local.

Depois de instalar o Moodle e criar o curso `INFO-BASICA`, aplique as melhorias com:

```powershell
docker compose exec -T -u www-data moodle php /opt/cetam-piloto/aplicar.php
```

- **Recuperação de senha.** Use **Esqueceu a senha?** no login. A caixa de entrada de testes fica em http://localhost:8025. O Mailpit captura as mensagens localmente. Para uma implantação, configure o serviço de e-mail institucional.
- **Relatórios.** Em **Administração do site → Relatórios → Relatórios personalizados**, abra **Acompanhamento de turmas**. O relatório usa a fonte Participantes do curso. Defina os públicos autorizados antes de compartilhar.
- **Certificados.** O cartão **Meus certificados** aparece no painel. O PDF de demonstração é gerado no primeiro download após a conclusão e fica armazenado para o aluno. O serviço `tarefas` executa as rotinas de conclusão do Moodle.
- **Tutor.** Abra **Tutor de estudos** dentro de **Informática Básica**. Para habilitar respostas, configure um provedor com a ação de geração de texto em **Administração do site → Geral → Provedores de IA**. A integração usa as páginas visíveis do curso como material de consulta.
- **Simple Certificate.** A atividade original de Informática Avançada foi restaurada na seção **Certificado**. A emissão exige nota final de pelo menos 60 de 100 e a conclusão da pesquisa de feedback. O piloto usa a revisão `1b134e5904aa92dbcce424ba4c2f5fe3698aa4de` do [repositório do plugin](https://github.com/bozoh/moodle-mod_simplecertificate). Para recriar a instalação, instale essa revisão em `public/mod/simplecertificate` e execute `php admin/cli/upgrade.php --non-interactive` antes de restaurar o curso. A versão declara suporte ao Moodle 5.1 e foi testada localmente para gerar o PDF no Moodle 5.3.
- **Certificados no painel.** O bloco local `cetamcerts` lista PDFs já emitidos pelo Simple Certificate para o aluno autenticado. Para recriá-lo, copie `piloto/blocks/cetamcerts` para `public/blocks/cetamcerts` no volume de código, execute a atualização do Moodle e aplique `piloto/aplicar.php`.
- **Painel CETAM.** A barra institucional usa azul CETAM, sem bandeira. Biblioteca, Suporte, Orientações Gerais e Espaço Tutor têm páginas locais. O bloco `cetamquicklinks` gera os atalhos conforme as permissões do usuário; o BI Acadêmico aparece no menu e no card apenas para a equipe autorizada. Para recriá-lo, copie `piloto/blocks/cetamquicklinks` para `public/blocks/cetamquicklinks`, execute a atualização do Moodle e `piloto/atualizar-painel.php`. Esse script corrige o vínculo dos Informativos e do Acesso rápido com todos os painéis pessoais, sem redefinir os demais blocos. As instâncias compartilhadas usam `subpagepattern = NULL`; não devem ser vinculadas ao identificador de um painel individual. `piloto/verificar-paineis.php` verifica o acesso por HTTP com contas temporárias de estudante e gestão, removidas ao final.
- **Progresso acadêmico.** A extensão `local_cetamprogress` mostra, acima das unidades, as atividades concluídas entre as acompanhadas pelo Moodle e a próxima atividade disponível para o aluno. Para recriar a instalação, copie `piloto/local/cetamprogress` para `public/local/cetamprogress`, execute a atualização do Moodle e aplique `piloto/aplicar.php`.
- **YouTube com acompanhamento.** O piloto usa o módulo `mod_youtubewpt`, revisão `f1a9ae8883e9b3f25b9c23ef3d0f0c2e1ff9ab25` do [repositório do plugin](https://github.com/willianmano/moodle-mod_youtubewpt). Para recriar a instalação, coloque essa revisão em `public/mod/youtubewpt` e execute `php admin/cli/upgrade.php --non-interactive`. Para usar em um curso, adicione uma atividade do módulo, preencha o identificador do vídeo e defina o percentual de visualização nas condições de conclusão.
