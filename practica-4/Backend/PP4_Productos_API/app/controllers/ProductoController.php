<?php
declare(strict_types=1);
// Controlador: traduce metodo HTTP y datos en operaciones del modelo Producto.
final class ProductoController {
    public function __construct(private Producto $model) {}
    public function handle(string $method, ?int $id): never {
        if ($method === 'GET') {
            if ($id === null) JsonView::send(200, ['data'=>$this->model->listar()]);
            $row = $this->model->buscar($id);
            if (!$row) throw new ApiError(404, 'Producto no encontrado');
            JsonView::send(200, ['data'=>$row]);
        }
        if ($method === 'POST' && $id === null) {
            $row = $this->model->crear($this->validate(jsonBody()));
            JsonView::send(201, ['data'=>$row]);
        }
        if ($method === 'PUT' && $id !== null) {
            $data = $this->validate(jsonBody());
            $row = $this->model->actualizar($id, $data);
            if (!$row) throw new ApiError(404, 'Producto no encontrado');
            JsonView::send(200, ['data'=>$row]);
        }
        if ($method === 'DELETE' && $id !== null) {
            if (!$this->model->eliminar($id)) throw new ApiError(404, 'Producto no encontrado');
            JsonView::send(204);
        }
        header('Allow: '.($id === null ? 'GET, POST, OPTIONS' : 'GET, PUT, DELETE, OPTIONS'));
        throw new ApiError(405, 'Metodo no permitido para este recurso');
    }
    // Validacion en el servidor: no se confia en las validaciones del formulario.
    private function validate(array $input): array {
        $errores = [];

        $nombre = is_string($input['nombre'] ?? null) ? trim($input['nombre']) : '';
        if (!preg_match('/^.{1,100}$/us', $nombre)) $errores[] = 'Nombre requerido (1-100 caracteres)';

        $precio = $input['precio'] ?? null;
        if (!is_int($precio) && !is_float($precio)) {
            $errores[] = 'El precio debe ser un numero';
        } elseif ($precio < 0) {
            $errores[] = 'El precio no puede ser negativo';
        } elseif ($precio > 9999999999.99) {
            $errores[] = 'El precio excede el maximo permitido';
        } elseif (abs($precio * 100 - round($precio * 100)) > 1e-6) {
            $errores[] = 'El precio admite hasta dos decimales';
        }

        $existencias = $input['existencias'] ?? null;
        if (!is_int($existencias) || $existencias < 0 || $existencias > 2147483647) {
            $errores[] = 'Las existencias deben ser un numero entero no negativo';
        }

        $categoriaId = $input['categoria_id'] ?? null;
        if (!is_int($categoriaId) || $categoriaId < 1) {
            $errores[] = 'Debe seleccionar una categoria valida';
        } elseif (!$this->model->categoriaExiste($categoriaId)) {
            $errores[] = 'La categoria seleccionada no existe';
        }

        if ($errores) throw new ApiError(422, implode('. ', $errores));
        return ['nombre'=>$nombre, 'precio'=>round((float)$precio, 2), 'existencias'=>$existencias, 'categoria_id'=>$categoriaId];
    }
}
