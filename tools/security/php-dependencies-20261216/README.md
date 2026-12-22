# Bibliotecas PHP — conjunto validado em 16/12/2026

Base testada: Moodle 5.3.2, PHP 8.3.37. Não aplicar cegamente a outras versões do Moodle.

O snapshot de Composer fixa as versões testadas. Foram eliminados 33 avisos em oito pacotes, incluindo três classificados como altos (AWS SDK, Guzzle e Symfony Filesystem). As versões instaladas e o lock retornaram zero avisos e zero pacotes abandonados na data da revisão. Isso não substitui auditorias futuras.

## Aplicação em cópia isolada

1. Faça backup consistente do código, banco, dados e configuração. Preserve a instalação atual para recuperação.
2. Copie composer.json e composer.lock desta pasta para a raiz da cópia do Moodle, ao lado de config.php (não para public/).
3. Com Composer oficial verificado, execute na cópia: composer install --no-dev --no-scripts --no-plugins --prefer-dist --no-interaction. Use install, não update, para reproduzir o conjunto.
4. Execute php mirror-bundled.php /caminho/absoluto/moodle. O Moodle carrega vendor/autoload.php antes do carregador nativo; o espelhamento também atualiza as bibliotecas distribuídas que continuam sendo utilizadas por includes diretos ou pelo carregador nativo. PHPMailer mantém os arquivos específicos do Moodle fora de src/.
5. Execute SECURITY_TEST_ROOT=/caminho/absoluto/moodle php test-runtime.php. O teste não envia e-mail: somente gera a mensagem MIME com o remetente e destinatário fictícios.
6. Execute composer check-platform-reqs --no-dev e composer audit --no-dev, com e sem --locked.
7. Valide os painéis de aluno e gestão, autenticação e redefinição de senha, e o percurso completo de professor/aluno em sala normal e gamificada. Os verificadores do projeto criam e removem dados fictícios.
8. Somente após os testes, publique o mesmo vendor/, composer.json, composer.lock, os diretórios espelhados e public/lib/thirdpartylibs.xml. Ative manutenção, pare o cron, limpe caches, reinicie o PHP e reative cron/acesso. Nunca copie a configuração, banco ou dados de teste para produção.

## Recuperação

Guarde a informação de existência do vendor/ anterior. Restaure os arquivos do backup como um conjunto, inclusive composer.json, composer.lock e thirdpartylibs.xml. Se não existia vendor/, mova o novo diretório para uma localização privada fora do webroot durante a recuperação. Limpe caches e reinicie PHP antes de liberar acesso.

Uma atualização oficial do Moodle pode substituir as bibliotecas e os manifestos. Refaça a comparação de compatibilidade e a auditoria após cada atualização; não sobreponha este snapshot a um core mais recente sem análise.

## Evidência desta revisão

O percurso isolado cobriu autoria por professor sem HTML, URL de vídeo e MP4, PDF/texto, questionário com erro e acerto, conclusão manual e automática por percentual de vídeo, XP real e ausência de pontuação duplicada. Os testes de autenticação cobriram bloqueio, autorização, expiração/reutilização de token de redefinição e invalidação de sessões.

As versões exatas estão no lock, incluindo AWS 3.415.0, Guzzle 7.19.0, PSR7 2.13.8, Symfony Filesystem 7.4.27, Firebase JWT 7.3.1, Lcobucci JWT 5.6.2, PHPMailer 7.5.0, Slim 4.16.1 e JMESPath 2.11.0.
