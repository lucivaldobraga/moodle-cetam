<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
\core\session\manager::set_user(get_admin());
$courses = \local_cetambi\report::allowed_courses();
$data = \local_cetambi\analytics::kpi_history($courses, null);
foreach (['registrations' => 30, 'courses' => 30, 'study' => 30, 'activity' => 24] as $name => $length) {
    if (count($data[$name]) !== $length) { throw new RuntimeException('Janela inválida: ' . $name); }
    foreach ($data[$name] as $value) {
        if ($value !== null && (!is_numeric($value) || $value < 0)) { throw new RuntimeException('Série inválida: ' . $name); }
    }
}
echo "OK: séries reais de cadastros, cursos, sessões e usuários ativos calculadas.\n";
$empty = \local_cetambi\analytics::kpi_history([], []);
if (array_sum($empty['registrations']) || array_sum($empty['courses']) || array_sum($empty['activity'])
        || count(array_filter($empty['study'], static fn($v) => $v !== null))) {
    throw new RuntimeException('Recorte vazio retornou dados externos.');
}
echo "OK: recorte vazio não retorna dados de outros cursos.\n";
