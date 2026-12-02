<?php
declare(strict_types=1);
// Persistencia local para iniciar sin MySQL. El archivo permanece fuera de public/.
final class JsonStore {
    public function __construct(private string $file, private array $initial) {}
    public function transaction(callable $work): mixed {
        $handle = fopen($this->file, 'c+');
        if (!$handle) throw new RuntimeException('No se pudo abrir el almacenamiento');
        try {
            if (!flock($handle, LOCK_EX)) throw new RuntimeException('No se pudo bloquear el almacenamiento');
            rewind($handle);
            $raw = stream_get_contents($handle);
            if ($raw === false) throw new RuntimeException('No se pudo leer el almacenamiento');
            $state = $raw === '' ? $this->initial : json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            $before = $state;
            $result = $work($state);
            if ($raw === '' || $state !== $before) {
                $encoded = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
                rewind($handle);
                if (!ftruncate($handle, 0) || fwrite($handle, $encoded) !== strlen($encoded) || !fflush($handle)) {
                    throw new RuntimeException('No se pudo guardar el almacenamiento');
                }
            }
            return $result;
        } finally { flock($handle, LOCK_UN); fclose($handle); }
    }
}
