<?php
declare(strict_types=1);
// Front controller: unico punto de entrada de la API.
ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
require __DIR__.'/../app/views/JsonView.php';
require __DIR__.'/../app/Http.php';
require __DIR__.'/../app/models/Categoria.php';
require __DIR__.'/../app/controllers/CategoriaController.php';
require __DIR__.'/../app/models/Producto.php';
require __DIR__.'/../app/controllers/ProductoController.php';
require __DIR__.'/../app/JsonStore.php';
require __DIR__.'/../app/Auth.php';
$config = require __DIR__.'/../config.php';
try {
    $method = $_SERVER['REQUEST_METHOD'];
    cors($config['origins'], ['GET','POST','PUT','DELETE','OPTIONS'], $config['cors']);
    $path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');
    if ($path === '' && $method === 'GET') JsonView::send(200, ['servicio'=>'Categorias y Productos MVC','prototipo'=>3]);
    $auth = new Auth($config['users']);
    if ($path === '/sesion') {
        if ($method === 'POST') JsonView::send(200, ['data'=>$auth->login(jsonBody())]);
        if ($method === 'GET') JsonView::send(200, ['data'=>$auth->requireUser()]);
        if ($method === 'DELETE') { $auth->requireUser(); $auth->logout(); JsonView::send(204); }
        header('Allow: GET, POST, DELETE, OPTIONS'); throw new ApiError(405, 'Metodo no permitido');
    }
    // Recursos: /categorias y /productos (PP4), con id opcional.
    if (!preg_match('~^/(categorias|productos)(?:/([1-9][0-9]{0,9}))?$~D', $path, $m)) throw new ApiError(404, 'Ruta no encontrada');
    $recurso = $m[1];
    $id = isset($m[2]) ? (int)$m[2] : null;
    $user = $auth->requireUser();
    if ($method !== 'GET' && $user['rol'] !== 'admin') throw new ApiError(403, 'Rol sin permiso de escritura');
    if ($recurso === 'productos') (new ProductoController(new Producto($config)))->handle($method, $id);
    (new CategoriaController(new Categoria($config)))->handle($method, $id);
} catch (ApiError $e) {
    JsonView::send($e->status, ['error'=>$e->getMessage()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    JsonView::send(500, ['error'=>'Error interno del servidor']);
}
