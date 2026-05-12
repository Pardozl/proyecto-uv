<?php
// Requiere: composer require php-mqtt/client
require 'vendor/autoload.php';
require_once 'db.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

$host  = '127.0.0.1';   // IP del broker Mosquitto
$port  = 1883;
$topic = 'sensor/bme280';

$settings = (new ConnectionSettings)->setConnectTimeout(10);
$client   = new MqttClient($host, $port, 'php_listener_' . uniqid());
$client->connect($settings);

$client->subscribe($topic, function (string $topic, string $msg) {
    $data = json_decode($msg, true);
    if (!$data) return;

    $conn = getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO lecturas (temperatura, humedad, presion, altitud)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('dddd',
        $data['temperatura'],
        $data['humedad'],
        $data['presion'],
        $data['altitud']
    );
    $stmt->execute();
    $conn->close();

    echo "[" . date('H:i:s') . "] Guardado: T={$data['temperatura']} H={$data['humedad']}\n";
}, 0);

$client->loop(true);   // escucha indefinidamente