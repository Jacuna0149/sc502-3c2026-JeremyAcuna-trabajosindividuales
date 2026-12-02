<?php
declare(strict_types=1);
// Modelo: acceso a datos. El controlador no conoce SQL ni archivos.
final class Categoria {
    private ?PDO $pdo = null;
    private ?JsonStore $store = null;
    public function __construct(array $config) {
        if ($config['driver'] === 'mysql') {
            $this->pdo = new PDO($config['dsn'], $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } else {
            $initial = json_decode(file_get_contents(__DIR__.'/../../storage/seed.json'), true, 32, JSON_THROW_ON_ERROR);
            $this->store = new JsonStore(__DIR__.'/../../storage/categorias.json', $initial);
        }
    }
    public function listar(): array {
        if ($this->pdo) return $this->pdo->query('SELECT id, nombre, descripcion FROM categorias ORDER BY id')->fetchAll();
        return $this->store->transaction(fn(array &$s) => array_values($s['items']));
    }
    public function buscar(int $id): ?array {
        if ($this->pdo) {
            $q = $this->pdo->prepare('SELECT id, nombre, descripcion FROM categorias WHERE id = ?');
            $q->execute([$id]); return $q->fetch() ?: null;
        }
        return $this->store->transaction(function(array &$s) use ($id) {
            foreach ($s['items'] as $row) if ($row['id'] === $id) return $row;
            return null;
        });
    }
    private function duplicate(PDOException $e): never {
        if (($e->errorInfo[1] ?? null) === 1062) throw new ApiError(409, 'El nombre ya existe');
        throw $e;
    }
    public function crear(array $data): array {
        if ($this->pdo) {
            try {
                $q = $this->pdo->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)');
                $q->execute([$data['nombre'], $data['descripcion']]);
            } catch (PDOException $e) { $this->duplicate($e); }
            return ['id'=>(int)$this->pdo->lastInsertId()] + $data;
        }
        return $this->store->transaction(function(array &$s) use ($data) {
            $this->checkName($s['items'], $data['nombre']);
            $row = ['id'=>$s['next_id']++] + $data;
            $s['items'][] = $row; return $row;
        });
    }
    public function actualizar(int $id, array $data): ?array {
        if ($this->pdo) {
            if (!$this->buscar($id)) return null;
            try {
                $q = $this->pdo->prepare('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?');
                $q->execute([$data['nombre'], $data['descripcion'], $id]);
            } catch (PDOException $e) { $this->duplicate($e); }
            return $this->buscar($id);
        }
        return $this->store->transaction(function(array &$s) use ($id, $data) {
            foreach ($s['items'] as $i=>$row) if ($row['id'] === $id) {
                $this->checkName($s['items'], $data['nombre'], $id);
                return $s['items'][$i] = ['id'=>$id] + $data;
            }
            return null;
        });
    }
    public function eliminar(int $id): bool {
        if ($this->pdo) {
            $q = $this->pdo->prepare('DELETE FROM categorias WHERE id = ?');
            try { $q->execute([$id]); }
            catch (PDOException $e) {
                // 1451: la clave foranea de productos impide borrar la categoria.
                if (($e->errorInfo[1] ?? null) === 1451) throw new ApiError(409, 'No se puede eliminar: la categoria tiene productos asociados');
                throw $e;
            }
            return $q->rowCount() > 0;
        }
        return $this->store->transaction(function(array &$s) use ($id) {
            foreach ($s['items'] as $i=>$row) if ($row['id'] === $id) {
                array_splice($s['items'], $i, 1); return true;
            }
            return false;
        });
    }
    private function checkName(array $items, string $name, int $except=0): void {
        foreach ($items as $row) if ($row['id'] !== $except && strcasecmp($row['nombre'], $name) === 0) {
            throw new ApiError(409, 'El nombre ya existe');
        }
    }
}
