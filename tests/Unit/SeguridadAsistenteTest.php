<?php

namespace Tests\Unit;

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Application\Service\ProyeccionesService;
use ReflectionClass;

/**
 * Suite de Pruebas de Seguridad del Asistente IA (Groq) y Control de Sanitización
 */
class SeguridadAsistenteTest
{
    private ProyeccionesService $service;

    public function __construct()
    {
        $ref = new ReflectionClass(ProyeccionesService::class);
        $this->service = $ref->newInstanceWithoutConstructor();
    }

    public function testSanitizacionPIIyXSS(): void
    {
        $entrada = "Hola soy <script>alert(1)</script> cc 1037654321 correo juan.perez@hwi.com.co consultar stock";
        $limpio = $this->service->sanitizarPrompt($entrada);

        assert(strpos($limpio, '<script>') === false, "Debe eliminar etiquetas HTML/XSS");
        assert(strpos($limpio, '1037654321') === false, "Debe anonimizar números de cédula");
        assert(strpos($limpio, 'juan.perez@hwi.com.co') === false, "Debe anonimizar correos electrónicos");
        assert(strpos($limpio, '[ID_OMITIDO]') !== false, "Debe reemplazar cédula por marcador");
        assert(strpos($limpio, '[CORREO_OMITIDO]') !== false, "Debe reemplazar correo por marcador");
        echo "[OK] testSanitizacionPIIyXSS\n";
    }

    public function testContextoAnonimizadoExcluyePreciosConfidenciales(): void
    {
        $kpis = [
            'precio' => 185900,
            'c_prom' => 14.5,
            'c_pred' => 15.2,
            'var' => 4.8,
            'stock_act' => 25.0,
            'stock_min' => 10.0,
            'stock_max' => 60.0,
            'lt_min' => 5,
            'lt_max' => 10,
            'sug_pedir' => 35.0,
            'momento_reorden' => 'Comprar antes de febrero de 2027'
        ];

        $ctx = $this->service->construirContextoAnonimizado('IMPRESOLVE', 'Todas', $kpis, 'GAL');

        assert(strpos($ctx, '185900') === false && strpos($ctx, '185,900') === false, "El contexto enviado a Groq NO debe incluir el precio unitario");
        assert(stripos($ctx, 'COP') === false && stripos($ctx, 'PRECIO') === false, "El contexto enviado a Groq NO debe contener campos financieros");
        assert(strpos($ctx, 'IMPRESOLVE') !== false && strpos($ctx, '25.00 GAL') !== false, "Debe conservar las métricas físicas agregadas");
        echo "[OK] testContextoAnonimizadoExcluyePreciosConfidenciales\n";
    }

    public function testValidacionRespuestaIAEliminaThinkYHTML(): void
    {
        $raw = "<think>razonamiento interno</think><b>Stock suficiente</b> para cubrir el mes.";
        $validada = $this->service->validarRespuestaIA($raw);

        assert(strpos($validada, '<think>') === false, "Debe eliminar etiquetas de razonamiento interno");
        assert(strpos($validada, '<b>') === false, "Debe eliminar etiquetas HTML de la respuesta");
        assert($validada === 'Stock suficiente para cubrir el mes.', "Debe preservar únicamente el texto limpio");
        echo "[OK] testValidacionRespuestaIAEliminaThinkYHTML\n";
    }

    public function testLimiteLongitudPrompt(): void
    {
        $largo = str_repeat("A", 1200);
        $limpio = $this->service->sanitizarPrompt($largo);
        assert(mb_strlen($limpio, 'UTF-8') === 500, "El prompt sanitizado debe truncarse a 500 caracteres");
        echo "[OK] testLimiteLongitudPrompt\n";
    }

    public function runAll(): void
    {
        echo "=== EJECUTANDO PRUEBAS DE SEGURIDAD: Asistente IA y Sanitización (PHP) ===\n";
        $this->testSanitizacionPIIyXSS();
        $this->testContextoAnonimizadoExcluyePreciosConfidenciales();
        $this->testValidacionRespuestaIAEliminaThinkYHTML();
        $this->testLimiteLongitudPrompt();
        echo "TODAS LAS PRUEBAS DE SEGURIDAD PASARON EXITOSAMENTE (4/4).\n\n";
    }
}

if (php_sapi_name() === 'cli') {
    $suite = new SeguridadAsistenteTest();
    $suite->runAll();
}
