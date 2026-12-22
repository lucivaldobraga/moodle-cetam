# Jitsi: papéis e permanência

O Moodle assina o JWT com context.user.moderator e context.user.affiliation conforme a capacidade moodle/course:manageactivities da turma. Alunos matriculados recebem member; professores autorizados recebem owner.

Instale mod_token_affiliation.lua no volume persistente de módulos personalizados do Prosody. O componente MUC deve carregar token_affiliation e token_verification, com ENABLE_AUTO_OWNER=0, JWT_ALLOW_EMPTY=0 e autenticação JWT. Use JICOFO_ENABLE_AUTH=0 no Jicofo: a verificação obrigatória do JWT continua no Prosody, enquanto o Jicofo deixa de promover automaticamente todos os usuários autenticados. O módulo aplica explicitamente o papel participant ao ocupante pendente; alterar apenas a afiliação não corrige o papel herdado pelo primeiro usuário de uma sala nova.

Na VPS atual, o arquivo fica em /srv/moodleead-jitsi/config/prosody/prosody-plugins-custom/mod_token_affiliation.lua. Recarregue o módulo com o console administrativo do Prosody; não é necessário reiniciar o contêiner. Participantes já conectados devem reentrar.

## Duração

Os eventos join, ping (30 segundos) e leave são enviados ao Moodle com sessão autenticada e sesskey. Os horários vêm do servidor. A tabela local_cetambi_video_session guarda períodos confirmados de conexão; intervalos de mais de 90 segundos sem confirmação são separados. O relatório de presença e o CSV somam a união dos intervalos por aluno, evitando duplicar dispositivos e abas. A gravação manual do professor é preservada.

A contagem mede conexão, não atenção ou participação pedagógica. Fechar abruptamente o navegador ou perder a rede pode deixar o último intervalo sem confirmação. Registros anteriores ao recurso não têm duração retroativa. A tela do aluno usa apenas mensagens de conexão, sem mensagens sobre registro de presença.

## Validação de 01/12/2026

A verificação real por BOSH/XMPP confirmou aluno como member/participant e professor como owner/moderator na mesma sala. A tentativa do aluno de remover o professor foi recusada pelo servidor. Após a saída do professor, o aluno continuou participante. Tokens inválidos foram recusados.

O fluxo HTTP do Moodle foi testado com contas temporárias: login, papéis assinados no JWT, join/ping/leave autenticados, tempo no CSV e bloqueio do relatório ao aluno. Todos os dados de teste foram removidos em finally.

Os verificadores reutilizáveis ficam em piloto/verificar-jitsi-papeis.php (conexões temporárias reais ao Jitsi) e piloto/verificar-videoconferencia.php (fluxo HTTP do Moodle com limpeza em finally). Ambos exigem execução CLI dentro do contêiner Moodle.
