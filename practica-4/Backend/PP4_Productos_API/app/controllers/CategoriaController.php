<?php
declare(strict_types=1);
// Controlador: traduce metodo HTTP y datos en operaciones del modelo.
final class CategoriaController {
    public function __construct(private Categoria $model) {}
    public function handle(string $method, ?int $id): never {
        if ($method === 'GET') {
            if ($id === null) JsonView::send(200, ['data'=>$this->model->listar()]);
            $row = $this->model->buscar($id);
            if (!$row) throw new ApiError(404, 'Categoria no encontrada');
            JsonView::send(200, ['data'=>$row]);
        }
        if ($method === 'POST' && $id === null) {
            $row = $this->model->crear($this->validate(jsonBody()));
            JsonView::send(201, ['data'=>$row]);
        }
        if ($method === 'PUT' && $id !== null) {
            $row = $this->model->actualizar($id, $this->validate(jsonBody()));
            if (!$row) throw new ApiError(404, 'Categoria no encontrada');
            JsonView::send(200, ['data'=>$row]);
        }
        if ($method === 'DELETE' && $id !== null) {
            if (!$this->model->eliminar($id)) throw new ApiError(404, 'Categoria no encontrada');
            JsonView::send(204);
        }
        header('Allow: '.($id === null ? 'GET, POST, OPTIONS' : 'GET, PUT, DELETE, OPTIONS'));
        throw new ApiError(405, 'Metodo no permitido para este recurso');
    }
    private function validate(array $input): array {
        $name = is_string($input['nombre'] ?? null) ? trim($input['nombre']) : '';
        $description = is_string($input['descripcion'] ?? null) ? trim($input['descripcion']) : null;
        if (!preg_match('/^.{1,80}$/us', $name) || $description === null || !preg_match('/^.{0,160}$/us', $description)) {
            throw new ApiError(422, 'Nombre requerido (1-80 caracteres); descripcion (0-160 caracteres)');
        }
        return ['nombre'=>$name, 'descripcion'=>$description];
    }
}
