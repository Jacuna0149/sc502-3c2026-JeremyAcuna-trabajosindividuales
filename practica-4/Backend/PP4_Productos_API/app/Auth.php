<?php
declare(strict_types=1);
// Tokens opacos: no se guardan en texto claro en el servidor.
final class Auth {
    private JsonStore $store;
    public function __construct(private array $users) {
        $this->store = new JsonStore(__DIR__.'/../storage/tokens.json', []);
    }
    public function login(array $body): array {
        $user = is_string($body['usuario'] ?? null) ? $body['usuario'] : '';
        $pass = is_string($body['clave'] ?? null) ? $body['clave'] : '';
        if (!isset($this->users[$user]) || !password_verify($pass, $this->users[$user]['hash'])) {
            throw new ApiError(401, 'Credenciales incorrectas');
        }
        $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token);
        $role = $this->users[$user]['rol']; $expiry = time()+3600;
        $this->store->transaction(function(array &$s) use ($hash,$user,$role,$expiry) {
            foreach ($s as $k=>$row) if ($row['expira'] <= time()) unset($s[$k]);
            $s[$hash] = ['usuario'=>$user,'rol'=>$role,'expira'=>$expiry];
        });
        return ['token'=>$token,'usuario'=>$user,'rol'=>$role,'expira_en'=>3600];
    }
    private function hashFromHeader(): string {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer ([a-f0-9]{64})$/iD', $header, $m)) {
            header('WWW-Authenticate: Bearer'); throw new ApiError(401, 'Token requerido');
        }
        return hash('sha256', $m[1]);
    }
    public function requireUser(): array {
        $key=$this->hashFromHeader();
        $row=$this->store->transaction(fn(array &$s) => $s[$key] ?? null);
        if (!$row || $row['expira'] <= time()) {
            header('WWW-Authenticate: Bearer'); throw new ApiError(401, 'Token invalido o expirado');
        }
        return $row;
    }
    public function logout(): void {
        $key=$this->hashFromHeader();
        $this->store->transaction(function(array &$s) use ($key) { unset($s[$key]); });
    }
}
