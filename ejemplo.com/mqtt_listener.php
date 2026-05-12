<?php
// Requiere: composer require php-mqtt/client
require 'vendor/autoload.php';
require_once 'db.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

// ── Configuración del broker ──────────────────────────────
// En Railway usa la variable de entorno MQTT_HOST,
// en local usa 127.0.0.1
$host  = getenv('MQTT_HOST') ?: '127.0.0.1';
$port  = intval(getenv('MQTT_PORT') ?: 1883);
$topic = 'sensor/bme280';

// ── Whitelist de nodos autorizados ────────────────────────
// Solo se guardan datos de nodos con estos IDs
$whitelist = ['ESP32_BME_01'];

// ── Rangos físicos válidos del BME280 ────────────────────
$rangos = [
    'temperatura' => [-40, 85],
    'humedad'     => [0, 100],
    'presion'     => [300, 1100],
    'altitud'     => [-500, 9000],
];

echo "[" . date('H:i:s') . "] Iniciando listener MQTT en {$host}:{$port}\n";
echo "[" . date('H:i:s') . "] Esperando mensajes en tópico: {$topic}\n";

// ── Conexión al broker ────────────────────────────────────
$settings = (new ConnectionSettings)->setConnectTimeout(10);
$client   = new MqttClient($host, $port, 'php_listener_' . uniqid());

try {
    $client->connect($settings);
    echo "[" . date('H:i:s') . "] Conectado al broker MQTT correctamente.\n";
} catch (Exception $e) {
    echo "[ERROR] No se pudo conectar al broker: " . $e->getMessage() . "\n";
    exit(1);
}

// ── Suscripción y procesamiento de mensajes ───────────────
$client->subscribe($topic, function (string $topic, string $msg) use ($whitelist, $rangos) {

    echo "[" . date('H:i:s') . "] Mensaje recibido: {$msg}\n";

    // 1. Validar que el JSON sea válido
    $data = json_decode($msg, true);
    if (!$data) {
        echo "[DESCARTADO] JSON inválido.\n";
        return;
    }

    // 2. Validar campos requeridos
    $campos = ['temperatura', 'humedad', 'presion', 'altitud'];
    foreach ($campos as $campo) {
        if (!isset($data[$campo])) {
            echo "[DESCARTADO] Campo faltante: {$campo}\n";
            return;
        }
    }

    // 3. Validar node_id (whitelist)
    $nodeId = $data['node_id'] ?? 'ESP32_BME_01';
    if (!in_array($nodeId, $whitelist)) {
        echo "[DESCARTADO] Nodo no autorizado: {$nodeId}\n";
        return;
    }

    // 4. Validar rangos físicos
    foreach ($rangos as $campo => [$min, $max]) {
        $valor = floatval($data[$campo]);
        if ($valor < $min || $valor > $max) {
            echo "[DESCARTADO] Valor fuera de rango en {$campo}: {$valor}\n";
            return;
        }
    }

    // 5. Guardar en MySQL
    try {
        $conn = getConnection();
        $stmt = $conn->prepare(
            "INSERT INTO lecturas (node_id, temperatura, humedad, presion, altitud)
             VALUES (?, ?, ?, ?, ?)"
        );
        $temp  = floatval($data['temperatura']);
        $hum   = floatval($data['humedad']);
        $pres  = floatval($data['presion']);
        $alt   = floatval($data['altitud']);

        $stmt->bind_param('sdddd', $nodeId, $temp, $hum, $pres, $alt);
        $stmt->execute();
        $conn->close();

        echo "[" . date('H:i:s') . "] ✓ Guardado — Nodo:{$nodeId} T={$temp}°C H={$hum}% P={$pres}hPa A={$alt}m\n";

    } catch (Exception $e) {
        echo "[ERROR] No se pudo guardar en BD: " . $e->getMessage() . "\n";
    }

}, 0);

// ── Loop infinito — escucha indefinidamente ───────────────
$client->loop(true);