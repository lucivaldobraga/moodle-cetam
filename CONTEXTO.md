# Portal EaD em outro computador

O Portal EaD é um piloto Moodle em português do Brasil. O GitHub reúne o código do portal, os plugins próprios, o tema, as capas e a documentação. Os cursos cadastrados, usuários, notas, conclusões, arquivos enviados e configurações de uma instalação existente ficam no PostgreSQL e na pasta de dados do Moodle.

## Retomar o código

Instale Git e Docker Desktop com contêineres Linux. No PowerShell, clone o projeto e entre na pasta.

```powershell
git clone https://github.com/lucivaldobraga/moodle-cetam.git
cd moodle-cetam
```

Para continuar o trabalho com o Codex, abra essa pasta como workspace. As instruções para agentes estão em [AGENTS.md](AGENTS.md). A versão do portal aplicada à hospedagem nesta revisão foi validada com o Moodle 5.3.2.

## Escolher a instalação

| Objetivo | O que preparar |
| --- | --- |
| Rodar um piloto novo | Pacote oficial do Moodle, dependências indicadas no [README](README.md) e um curso fictício `INFO-BASICA`. |
| Reproduzir uma turma específica | Instalação local com os plugins da turma e um backup `.mbz` autorizado para restaurar pelo Moodle. |
| Recuperar uma instalação completa | Snapshot privado e consistente com o código instalado, banco PostgreSQL e `moodledata`. Siga o guia de [restauração](.deployment/README.md). |

Para desenvolvimento, prefira dados fictícios. Em uma cópia de uma instalação, configure o endereço local antes de abrir o site e direcione o SMTP ao Mailpit. Credenciais de IA, OAuth, e-mail e outras integrações devem ser configuradas no ambiente que as usa. As quatro capas que acompanham o código ficam em [piloto/assets/course-covers](piloto/assets/course-covers). Cadastre-as nas configurações dos cursos correspondentes se a instalação for nova.

## Onde continuar

| Área | Arquivos de referência |
| --- | --- |
| Home, login, painel e tema | `piloto/inicio.php`, `piloto/assets/platform-redesign.css`, `piloto/assets/platform-theme.js`, `piloto/blocks/` |
| Salas comuns e gamificadas | `piloto/format/portal/`, `piloto/local/cetambi/sala-demo.php`, `piloto/assets/classroom-frame.css` |
| Criação de turmas e curadoria | `piloto/local/cetambi/criar-turma.php`, `piloto/local/cetambi/curadoria.php`, [fluxo pedagógico](piloto/GUIA-FLUXO-PEDAGOGICO.md) |
| BI, atendimento e permissões | `piloto/local/cetambi/`, [guia de e-mail e BI](piloto/GUIA-EMAIL-BI.md) |

## Validação local

Confirme `docker compose ps`, acesse o Moodle em `http://localhost:8080` e abra o Mailpit em `http://localhost:8025`. Com uma turma de teste instalada, execute o verificador do painel com os perfis de aluno e gestão temporários.

```powershell
docker compose exec -T -u www-data moodle php /opt/portal-ead/verificar-paineis.php
```

Ao revisar a interface, abra a criação de turma e a sala em modo claro e escuro. Teste a navegação entre duas atividades e confirme que apenas a aula aberta recebe o rótulo **Em exibição**. Confira a reprodução de um vídeo já concluído e o acesso à curadoria com perfil docente. Para pausar o ambiente, use `docker compose stop`.
