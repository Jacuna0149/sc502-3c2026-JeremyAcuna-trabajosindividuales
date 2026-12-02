<?php
declare(strict_types=1);
final class ApiError extends RuntimeException {
    public function __construct(public readonly int $status, string $message) { parent::__construct($message); }
}
function jsonBody(): array {
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        throw new ApiError(415, 'Se requiere Content-Type: application/json');
    }
    $raw = file_get_contents('php://input', false, null, 0, 16385);
    if ($raw === false || strlen($raw) > 16384) throw new ApiError(413, 'Cuerpo demasiado grande');
    try { $value = json_decode($raw, true, 32, JSON_THROW_ON_ERROR); }
    catch (JsonException) { throw new ApiError(400, 'JSON invalido'); }
    if (!is_array($value) || array_is_list($value)) throw new ApiError(400, 'Se espera un objeto JSON');
    return $value;
}
function cors(array $allowed, array $methods, bool $enabled): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    header('Vary: Origin');
    // Origin: null no identifica un archivo confiable: limitar al laboratorio local.
    if ($origin === 'null' && (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        || !preg_match('~^(?:localhost|127\.0\.0\.1)(?::[0-9]{1,5})?$~iD', $_SERVER['HTTP_HOST'] ?? ''))) {
        throw new ApiError(403, 'Origen opaco permitido solo en laboratorio local');
    }
    if ($origin !== '' && $enabled && in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: '.$origin);
        header('Access-Control-Allow-Methods: '.implode(', ', $methods));
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Max-Age: 0'); // facilita observar OPTIONS en clase
    } elseif ($origin !== '' && $enabled) {
        throw new ApiError(403, 'Origen no autorizado');
    }
    if ($method === 'OPTIONS') {
        if (!$enabled || !in_array($origin, $allowed, true)) throw new ApiError(403, 'Preflight no autorizado');
        $requested = $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'] ?? '';
        if ($requested !== '' && !in_array($requested, $methods, true)) throw new ApiError(405, 'Metodo no autorizado');
        JsonView::send(204);
    }
}
