<?php
require_once __DIR__ . '/../../../../../vendor/autoload.php';

use App\Application\Service\ProyeccionesService;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
date_default_timezone_set('America/Bogota');

// Control de sesión y RBAC para proteger el endpoint de proyecciones y asistente IA
if (session_status() === PHP_SESSION_NONE) {
    $session_dir = __DIR__ . '/../../../../../sessions';
    if (!is_dir($session_dir)) {
        @mkdir($session_dir, 0777, true);
    }
    $session_path = realpath($session_dir);
    if ($session_path !== false && is_dir($session_path) && is_writable($session_path)) {
        ini_set('session.save_path', $session_path);
    }
    session_start();
}

if (!isset($_SESSION['administrador'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'No autenticado. Inicie sesión para acceder al módulo de proyecciones y asistente.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$permisos = $_SESSION['permisosAdministradores'] ?? [];
$permisosTipos = !empty($permisos) ? array_column($permisos, 'tipo_permiso') : [];
if (!in_array('Gestión Químicos', $permisosTipos, true)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Acceso denegado. Se requiere el permiso de Gestión Químicos.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$service = new ProyeccionesService();
$response = ['success' => false, 'message' => 'Acción no válida'];

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = $_GET['action'] ?? null;
        switch ($action) {
            case 'onGet_filtros':
                $response = $service->getFiltros();
                break;
            case 'onGet_proyeccion':
                $quimico       = $_GET['quimico'] ?? '';
                $celula        = $_GET['celula'] ?? 'Todas';
                $verSiguiente  = filter_var($_GET['ver_anio_siguiente'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $response = $service->getProyeccion($quimico, $celula, $verSiguiente);
                break;
            default:
                http_response_code(400);
                throw new Exception("Acción desconocida: '{$action}'");
        }
    } elseif ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            http_response_code(400);
            throw new Exception('Cuerpo JSON inválido.');
        }
        $action = $data['action'] ?? null;

        switch ($action) {
            case 'onPost_chat':
                $prompt    = is_string($data['prompt'] ?? null) ? $data['prompt'] : '';
                $quimico   = is_string($data['quimico'] ?? null) ? $data['quimico'] : '';
                $celula    = is_string($data['celula'] ?? null) ? $data['celula'] : 'Todas';
                $historial = is_array($data['historial'] ?? null) ? $data['historial'] : [];
                $response = $service->chat($prompt, $quimico, $celula, $historial);
                break;
            default:
                http_response_code(400);
                throw new Exception("Acción POST no permitida: '{$action}'");
        }
    } else {
        http_response_code(405);
        throw new Exception('Método HTTP no permitido.');
    }
} catch (Exception $e) {
    if (http_response_code() === 200) {
        http_response_code(400);
    }
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit();
