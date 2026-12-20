<?php
declare(strict_types=1);
require_once __DIR__ . '/ip.php';

function rows(PDO $db, string $sql, array $params = []): array {
    $q = $db->prepare($sql);
    $q->execute($params);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function execute(PDO $db, string $sql, array $params): void {
    $q = $db->prepare($sql);
    $q->execute($params);
}

function positive_id(mixed $value): int {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) throw new InvalidArgumentException('Identificador no válido.');
    return $id;
}

function input_text(array $input, string $key, int $max, bool $required = true): string {
    $raw = $input[$key] ?? '';
    if (!is_string($raw)) throw new InvalidArgumentException('Entrada no válida.');
    $value = trim($raw);
    if (($required && $value === '') || !preg_match('//u', $value) || preg_match_all('/./us', $value) > $max) {
        throw new InvalidArgumentException("Campo $key: longitud no válida.");
    }
    return $value;
}

function save_inventory(PDO $db, string $kind, array $input): void {
    $id = empty($input['id']) ? null : positive_id($input['id']);
    $name = input_text($input, 'name', 120);
    if ($kind === 'vlans') {
        $tag = positive_id($input['tag'] ?? null);
        if ($tag > 4094) throw new InvalidArgumentException('La VLAN debe estar entre 1 y 4094.');
        if ($id) execute($db, 'UPDATE vlans SET name=?, tag=? WHERE id=?', [$name,$tag,$id]);
        else execute($db, 'INSERT INTO vlans (name,tag) VALUES (?,?)', [$name,$tag]);
        return;
    }
    if ($kind === 'networks') {
        $cidr = parse_cidr(input_text($input,'cidr',43));
        $vlan = empty($input['vlan_id']) ? null : positive_id($input['vlan_id']);
        foreach (rows($db, 'SELECT id,cidr FROM networks FOR UPDATE') as $other) {
            if ((int)$other['id'] !== $id && cidr_overlaps($cidr, parse_cidr($other['cidr']))) {
                throw new InvalidArgumentException('La red se solapa con ' . $other['cidr'] . '.');
            }
        }
        if ($id) {
            foreach (rows($db, 'SELECT ip FROM devices WHERE network_id=? FOR UPDATE', [$id]) as $device) {
                if (!contains_ip($cidr, $device['ip'])) throw new InvalidArgumentException('La nueva red dejaría dispositivos fuera de rango.');
            }
            execute($db, 'UPDATE networks SET name=?, cidr=?, vlan_id=? WHERE id=?', [$name,$cidr['cidr'],$vlan,$id]);
        } else execute($db, 'INSERT INTO networks (name,cidr,vlan_id) VALUES (?,?,?)', [$name,$cidr['cidr'],$vlan]);
        return;
    }
    if ($kind === 'devices') {
        $ip = canonical_ip(input_text($input,'ip',45));
        $network = positive_id($input['network_id'] ?? null);
        $net = rows($db, 'SELECT cidr FROM networks WHERE id=? FOR UPDATE', [$network]);
        if (!$net || !contains_ip(parse_cidr($net[0]['cidr']),$ip)) {
            throw new InvalidArgumentException('La IP no pertenece a la red seleccionada.');
        }
        $notes = input_text($input, 'notes', 500, false);
        if ($id) execute($db, 'UPDATE devices SET name=?, ip=?, network_id=?, notes=? WHERE id=?', [$name,$ip,$network,$notes,$id]);
        else execute($db, 'INSERT INTO devices (name,ip,network_id,notes) VALUES (?,?,?,?)', [$name,$ip,$network,$notes]);
        return;
    }
    throw new InvalidArgumentException('Tipo no válido.');
}

function delete_inventory(PDO $db, string $kind, int $id): void {
    $sql = match ($kind) {
        'vlans' => 'DELETE FROM vlans WHERE id=?',
        'networks' => 'DELETE FROM networks WHERE id=?',
        'devices' => 'DELETE FROM devices WHERE id=?',
        default => throw new InvalidArgumentException('Tipo no válido.')
    };
    execute($db, $sql, [$id]);
}
