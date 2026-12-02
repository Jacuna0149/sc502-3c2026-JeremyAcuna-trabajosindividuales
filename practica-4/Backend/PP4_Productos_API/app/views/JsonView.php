<?php
declare(strict_types=1);
// Vista de la API: representa el resultado como JSON, no como HTML.
final class JsonView {
    public static function send(int $status, mixed $data = null): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($status !== 204) echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}
