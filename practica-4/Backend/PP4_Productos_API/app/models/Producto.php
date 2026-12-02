<?php
declare(strict_types=1);
// Modelo: acceso a datos de productos con PDO y consultas preparadas (MySQL/MariaDB).
final class Producto {
    private PDO $pdo;
    private const SELECT = 'SELECT p.id, p.nombre, p.precio, p.existencias, p.categoria_id, c.nombre AS categoria
        FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id';

    public function __construct(array $config) {
        if ($config['driver'] !== 'mysql') {
            throw new ApiError(503, 'Productos requiere MySQL: configure driver mysql en config.php');
        }
        $this->pdo = new PDO($config['dsn'], $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
    // DECIMAL llega como texto desde PDO: se convierte a numero para el JSON.
    private function tipar(array $row): array {
        return [
            'id' => (int)$row['id'],
            'nombre' => $row['nombre'],
            'precio' => (float)$row['precio'],
            'existencias' => (int)$row['existencias'],
            'categoria_id' => (int)$row['categoria_id'],
            'categoria' => $row['categoria']
        ];
    }
    public function listar(): array {
        $rows = $this->pdo->query(self::SELECT.' ORDER BY p.id')->fetchAll();
        return array_map(fn(array $r) => $this->tipar($r), $rows);
    }
    public function buscar(int $id): ?array {
        $q = $this->pdo->prepare(self::SELECT.' WHERE p.id = ?');
        $q->execute([$id]);
        $row = $q->fetch();
        return $row ? $this->tipar($row) : null;
    }
    public function categoriaExiste(int $categoriaId): bool {
        $q = $this->pdo->prepare('SELECT 1 FROM categorias WHERE id = ?');
        $q->execute([$categoriaId]);
        return (bool)$q->fetchColumn();
    }
    // 1452: la categoria se elimino entre la validacion y el INSERT/UPDATE.
    private function integridad(PDOException $e): never {
        if (($e->errorInfo[1] ?? null) === 1452) throw new ApiError(422, 'La categoria seleccionada no existe');
        throw $e;
    }
    public function crear(array $data): array {
        try {
            $q = $this->pdo->prepare('INSERT INTO productos (nombre, precio, existencias, categoria_id) VALUES (?, ?, ?, ?)');
            $q->execute([$data['nombre'], $data['precio'], $data['existencias'], $data['categoria_id']]);
        } catch (PDOException $e) { $this->integridad($e); }
        return $this->buscar((int)$this->pdo->lastInsertId());
    }
    public function actualizar(int $id, array $data): ?array {
        if (!$this->buscar($id)) return null;
        try {
            $q = $this->pdo->prepare('UPDATE productos SET nombre = ?, precio = ?, existencias = ?, categoria_id = ? WHERE id = ?');
            $q->execute([$data['nombre'], $data['precio'], $data['existencias'], $data['categoria_id'], $id]);
        } catch (PDOException $e) { $this->integridad($e); }
        return $this->buscar($id);
    }
    public function eliminar(int $id): bool {
        $q = $this->pdo->prepare('DELETE FROM productos WHERE id = ?');
        $q->execute([$id]);
        return $q->rowCount() > 0;
    }
}
