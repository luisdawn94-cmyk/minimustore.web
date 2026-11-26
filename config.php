<?php
declare(strict_types=1);
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'minimu_store');
define('DB_USER', 'root');
define('DB_PASS', '');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        // Crea la tabla de fotografías adicionales si aún no existe.
        // Esto evita el error "Table producto_imagenes doesn't exist"
        // al abrir la ficha o guardar productos con varias fotografías.
        $pdo->exec("CREATE TABLE IF NOT EXISTS producto_imagenes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            producto_id INT NOT NULL,
            imagen VARCHAR(255) NOT NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_producto_imagenes_producto (producto_id),
            CONSTRAINT fk_producto_imagenes_producto
                FOREIGN KEY (producto_id) REFERENCES productos(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    return $pdo;
}
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function setting(string $key, string $default = ''): string {
    $stmt = db()->prepare('SELECT valor FROM configuracion WHERE clave = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : (string)$value;
}
function money(float $amount): string {
    return number_format($amount, 2, ',', '.');
}

/**
 * Obtiene las tasas USD y EUR publicadas para BCV.
 * La consulta se almacena durante 30 minutos para no llamar a la API en cada visita.
 * Si el servicio no responde, conserva la última tasa válida guardada.
 */
function bcvRates(bool $forceRefresh = false): array {
    $usd = (float) setting('bcv_usd', setting('tasa', '0'));
    $eur = (float) setting('bcv_eur', '0');
    $effectiveDate = setting('bcv_fecha', '');
    $updatedAt = setting('bcv_actualizado', '');
    $savedAt = (int) setting('bcv_guardado_ts', '0');

    if (!$forceRefresh && $savedAt > 0 && (time() - $savedAt) < 1800 && $usd > 0 && $eur > 0) {
        return ['USD' => $usd, 'EUR' => $eur, 'effective_date' => $effectiveDate,
                'updated_at' => $updatedAt, 'fresh' => true, 'source' => 'cache'];
    }

    $url = 'https://bcv.today/api/v1/rate.json';
    $json = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Cache-Control: no-cache'],
            CURLOPT_USERAGENT => 'MINIMU-STORE/1.0'
        ]);
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($response !== false && $status >= 200 && $status < 300) {
            $json = $response;
        }
    }

    // Alternativa para servidores donde cURL no esté disponible o no consiga conectar.
    if ($json === false) {
        $context = stream_context_create(['http' => [
            'timeout' => 10,
            'ignore_errors' => false,
            'header' => "Accept: application/json\r\nCache-Control: no-cache\r\nUser-Agent: MINIMU-STORE/1.0\r\n"
        ]]);
        $json = @file_get_contents($url, false, $context);
    }

    if ($json !== false) {
        $data = json_decode($json, true);
        $newUsd = is_array($data) ? (float) ($data['USD'] ?? 0) : 0;
        $newEur = is_array($data) ? (float) ($data['EUR'] ?? 0) : 0;
        if ($newUsd > 0 && $newEur > 0) {
            $effectiveDate = (string) ($data['effective_date'] ?? $data['date'] ?? '');
            $updatedAt = (string) ($data['updated_at'] ?? '');
            $savedAt = time();
            $values = [
                'bcv_usd' => (string) $newUsd,
                'bcv_eur' => (string) $newEur,
                'bcv_fecha' => $effectiveDate,
                'bcv_actualizado' => $updatedAt,
                'bcv_guardado_ts' => (string) $savedAt,
                // Mantiene compatibilidad con cualquier sección antigua que lea "tasa".
                'tasa' => (string) $newUsd
            ];
            $stmt = db()->prepare('INSERT INTO configuracion (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
            foreach ($values as $key => $value) {
                $stmt->execute([$key, $value]);
            }
            $usd = $newUsd;
            $eur = $newEur;
            return ['USD' => $usd, 'EUR' => $eur, 'effective_date' => $effectiveDate,
                    'updated_at' => $updatedAt, 'fresh' => true, 'source' => 'api'];
        }
    }

    return ['USD' => $usd, 'EUR' => $eur, 'effective_date' => $effectiveDate,
            'updated_at' => $updatedAt, 'fresh' => false, 'source' => 'saved'];
}

/**
 * Convierte el precio escrito en USD multiplicándolo directamente por la tasa
 * EUR/VES, tal como lo solicitó el administrador de MINIMU STORE.
 * Nota: esta regla trata 1 USD del precio como 1 EUR para el cálculo.
 */
function usdToVes(float $amountUsd, array $rates): float {
    $eurRate = (float) ($rates['EUR'] ?? 0);
    if ($eurRate <= 0) return 0.0;
    return $amountUsd * $eurRate;
}
