<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
final class signup_profile {
    public static function birthdate(string $value): ?int {
        if ($value === '') { return null; }
        $zone = new \DateTimeZone('America/Manaus');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        if (!$date || $date->format('Y-m-d') !== $value || $value < '1900-01-01' || $date > new \DateTimeImmutable('today', $zone)) { return null; }
        return $date->setTime(12, 0)->getTimestamp();
    }
    public static function validate(array $data): array {
        $errors = [];
        if (!in_array((string)($data['sexo'] ?? ''), ['', '0', '1', '2', '3'], true)) { $errors['sexo'] = 'Selecione uma das opções de sexo.'; }
        if (!empty($data['birthdate']) && self::birthdate((string)$data['birthdate']) === null) { $errors['birthdate'] = 'Informe uma data de nascimento válida, até a data de hoje.'; }
        return $errors;
    }
    public static function apply(\stdClass $user, array $data): void {
        if (isset($data['sexo']) && (string)$data['sexo'] !== '') { $user->profile_field_portal_sexo = ['Feminino', 'Masculino', 'Outro', 'Prefiro não informar'][(int)$data['sexo']]; }
        if ($date = self::birthdate((string)($data['birthdate'] ?? ''))) { $user->profile_field_portal_nascimento = $date; }
    }
}
