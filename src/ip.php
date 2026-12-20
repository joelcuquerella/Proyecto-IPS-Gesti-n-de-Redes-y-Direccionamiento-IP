<?php
declare(strict_types=1);

function ip_bytes(string $ip): string {
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        throw new InvalidArgumentException('Dirección IP no válida.');
    }
    return inet_pton($ip);
}

function mask_ip(string $bytes, int $prefix, bool $last = false): string {
    $out = '';
    for ($i = 0; $i < strlen($bytes); $i++) {
        $bits = max(0, min(8, $prefix - $i * 8));
        $mask = $bits === 0 ? 0 : (255 << (8 - $bits)) & 255;
        $out .= chr((ord($bytes[$i]) & $mask) | ($last ? (255 ^ $mask) : 0));
    }
    return $out;
}

function parse_cidr(string $cidr): array {
    $parts = explode('/', trim($cidr));
    if (count($parts) !== 2 || !preg_match('/^\d{1,3}$/D', $parts[1])) {
        throw new InvalidArgumentException('CIDR no válido. Ejemplo: 192.0.2.0/24.');
    }
    $bytes = ip_bytes($parts[0]);
    $prefix = (int)$parts[1];
    $max = strlen($bytes) * 8;
    if ($prefix > $max) {
        throw new InvalidArgumentException('Longitud de prefijo no válida.');
    }
    $first = mask_ip($bytes, $prefix);
    return [
        'cidr' => inet_ntop($first) . '/' . $prefix,
        'first' => $first,
        'last' => mask_ip($bytes, $prefix, true),
        'prefix' => $prefix,
        'version' => $max === 32 ? 4 : 6,
        'host_bits' => $max - $prefix,
    ];
}

function contains_ip(array $network, string $address): bool {
    $bytes = ip_bytes($address);
    return strlen($bytes) === strlen($network['first'])
        && mask_ip($bytes, $network['prefix']) === $network['first'];
}

function cidr_overlaps(array $a, array $b): bool {
    return $a['version'] === $b['version']
        && strcmp($a['first'], $b['last']) <= 0
        && strcmp($b['first'], $a['last']) <= 0;
}

function canonical_ip(string $address): string {
    return inet_ntop(ip_bytes(trim($address)));
}
