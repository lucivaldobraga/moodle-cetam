<?php
require '/var/www/html/config.php';
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/cetam-orientacoes.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Orientações Gerais da EaD');
$PAGE->set_heading('Orientações Gerais da EaD');
$PAGE->add_body_class('cetam-service-page');
$PAGE->requires->css(new moodle_url('/cetam-assets/servicos.css?v=2'));
echo $OUTPUT->header();
?>
<div class="cetam-service">
    <section class="cetam-service-hero cetam-service-hero-with-icon">
        <span class="cetam-service-hero-icon"><span class="fa fa-compass" aria-hidden="true"></span></span>
        <div>
        <span class="cetam-service-eyebrow">GUIA DE ESTUDOS NO AMBIENTE VIRTUAL</span>
        <h2>Organize seus estudos e acompanhe sua aprendizagem</h2>
        <p>Em cada sala, você encontra o roteiro, os materiais, as atividades e os critérios de avaliação. Comece pelas orientações do curso e reserve tempo para estudar com regularidade.</p>
        <a class="btn btn-primary" href="<?php echo (new moodle_url('/my/courses.php'))->out(); ?>">Acessar meus cursos</a>
        </div>
    </section>
    <nav class="cetam-guide-nav" aria-label="Navegação das orientações">
        <a href="#modalidades">Como estudar</a>
        <a href="#avaliacao">Avaliação e conclusão</a>
        <a href="#duvidas">Dúvidas frequentes</a>
    </nav>
    <div class="cetam-service-grid cetam-service-grid-two" id="modalidades">
        <section class="cetam-service-card">
            <span class="fa fa-book cetam-service-icon" aria-hidden="true"></span>
            <h2>Cursos autoinstrucionais</h2>
            <p>Você organiza sua rotina e segue o percurso preparado na sala virtual.</p>
            <ol class="cetam-service-steps">
                <li>Leia a apresentação, o roteiro de aprendizagem e os avisos.</li>
                <li>Estude os e-books e acompanhe vídeos e outros materiais de cada unidade.</li>
                <li>Realize as atividades e confira as notas e os requisitos de conclusão.</li>
                <li>Responda às avaliações institucionais quando forem solicitadas.</li>
                <li>Ao cumprir os requisitos, abra a atividade de certificação para emitir o documento.</li>
            </ol>
        </section>
        <section class="cetam-service-card">
            <span class="fa fa-comments cetam-service-icon" aria-hidden="true"></span>
            <h2>Cursos com tutoria</h2>
            <p>Você conta com orientação pedagógica nos canais e horários definidos pelo curso.</p>
            <ol class="cetam-service-steps">
                <li>Leia o cronograma e verifique os prazos de cada unidade.</li>
                <li>Estude os materiais antes de realizar as atividades.</li>
                <li>Participe dos fóruns e dos encontros previstos no cronograma.</li>
                <li>Envie as atividades e acompanhe as devolutivas e notas.</li>
                <li>Confira as próximas etapas do curso e as condições de certificação.</li>
            </ol>
        </section>
    </div>
    <section class="cetam-service-note" id="avaliacao">
        <h2>Avaliação e conclusão</h2>
        <p>Observe a nota mínima e as condições apresentadas na sua sala. As escalas de nota podem variar entre os cursos.</p>
        <p>Nos questionários, finalize a tentativa em <strong>Enviar tudo e terminar</strong>. Abrir a atividade ou visualizar uma prévia não corresponde ao envio de uma tentativa de estudante.</p>
        <p class="mb-0">Em vídeos com acompanhamento, a conclusão depende da porcentagem exigida na atividade. Use os controles disponíveis e aguarde a confirmação de que o progresso foi salvo.</p>
    </section>
    <section class="cetam-service-section" id="atalhos">
        <h2>Encontre o que precisa</h2>
        <div class="cetam-service-grid">
            <a class="cetam-service-link" href="<?php echo (new moodle_url('/local/cetam-estudos.php'))->out(); ?>"><strong>Seu acompanhamento</strong><span>Consulte o progresso, os prazos e as atividades pendentes.</span></a>
            <a class="cetam-service-link" href="<?php echo (new moodle_url('/local/cetam-biblioteca.php'))->out(); ?>"><strong>Biblioteca</strong><span>Encontre acervos públicos e os materiais disponíveis nos seus cursos.</span></a>
            <a class="cetam-service-link" href="<?php echo (new moodle_url('/local/cetam-certificados.php'))->out(); ?>"><strong>Meus certificados</strong><span>Acesse os certificados já emitidos para sua conta.</span></a>
        </div>
    </section>
    <section class="cetam-service-section" id="duvidas">
        <h2>Dúvidas frequentes</h2>
        <details class="cetam-service-faq"><summary>Meu curso não aparece. O que faço?</summary><p>Confira se entrou com a conta usada na matrícula. Se o curso continuar ausente, entre em contato com a secretaria pela <a href="<?php echo (new moodle_url('/local/cetam-suporte.php'))->out(); ?>">Central de Atendimento</a>.</p></details>
        <details class="cetam-service-faq"><summary>Terminei as atividades, mas meu certificado não aparece.</summary><p>Confira os requisitos de conclusão e de certificação da sala. Quando houver uma atividade de certificado, abra-a e emita o PDF. Os documentos emitidos ficam disponíveis em Meus certificados.</p></details>
        <details class="cetam-service-faq"><summary>Como uso o assistente de estudos?</summary><p>Abra o recurso Tutor de estudos (IA) dentro do curso, faça uma pergunta sobre os materiais e confira as fontes apresentadas junto da resposta. Confirme informações importantes nos conteúdos da disciplina.</p></details>
        <details class="cetam-service-faq"><summary>Posso estudar pelo celular?</summary><p>Sim. Use um navegador atualizado, mantenha uma conexão estável e confira a confirmação de envio ao entregar atividades. Para estudar materiais extensos, use a opção de download disponibilizada na sala.</p></details>
    </section>
    <p class="mt-4">Precisa de ajuda? <a href="<?php echo (new moodle_url('/local/cetam-suporte.php'))->out(); ?>">Fale com o suporte ou com a secretaria.</a></p>
</div>
<?php echo $OUTPUT->footer();
