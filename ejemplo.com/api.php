<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$conn   = getConnection();
$action = $_GET['action'] ?? '';

switch ($action) {

    // GET /api.php?action=historial&horas=1
    case 'historial':
        $horas = intval($_GET['horas'] ?? 1);
        $stmt  = $conn->prepare(
            "SELECT * FROM lecturas
             WHERE timestamp >= NOW() - INTERVAL ? HOUR
             ORDER BY timestamp ASC"
        );
        $stmt->bind_param('i', $horas);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['data' => $rows]);
        break;

    // GET /api.php?action=estadisticas
    case 'estadisticas':
        $r = $conn->query(
            "SELECT
               ROUND(MIN(temperatura),2) AS temp_min,
               ROUND(MAX(temperatura),2) AS temp_max,
               ROUND(AVG(temperatura),2) AS temp_avg,
               ROUND(MIN(humedad),2)     AS hum_min,
               ROUND(MAX(humedad),2)     AS hum_max,
               ROUND(AVG(humedad),2)     AS hum_avg,
               ROUND(MIN(presion),2)     AS pres_min,
               ROUND(MAX(presion),2)     AS pres_max,
               ROUND(AVG(presion),2)     AS pres_avg,
               COUNT(*)                 AS total
             FROM lecturas"
        )->fetch_assoc();
        echo json_encode(['data' => $r]);
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
}
$conn->close();