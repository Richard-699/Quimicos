<?php

namespace Tests\Unit;

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Application\Service\ProyeccionesService;
use ReflectionClass;
use ReflectionMethod;

/**
 * Suite de Pruebas Unitarias para el Algoritmo Predictivo DHMR (Damped Holt Mean-Reverting)
 * Invoca directamente la implementación productiva de ProyeccionesService mediante reflexión.
 */
class ProyeccionesServiceTest
{
    private ProyeccionesService $service;
    private ReflectionMethod $metodoPronostico;

    public function __construct()
    {
        $ref = new ReflectionClass(ProyeccionesService::class);
        $this->service = $ref->newInstanceWithoutConstructor();
        $this->metodoPronostico = $ref->getMethod('generarPronosticoDemanda');
        $this->metodoPronostico->setAccessible(true);
    }

    private function generarPronostico(array $consumosValidos, int $numMeses): array
    {
        return $this->metodoPronostico->invoke($this->service, $consumosValidos, $numMeses);
    }

    public function testSerieVaciaRetornaDefecto(): void
    {
        $res = $this->generarPronostico([], 6);
        assert(count($res) === 6, "Debe devolver 6 predicciones");
        assert($res[0] === 0.1, "Con serie vacía el valor base de seguridad debe ser 0.1");
        echo "[OK] testSerieVaciaRetornaDefecto\n";
    }

    public function testUnicoPuntoRetornaConstante(): void
    {
        $res = $this->generarPronostico([150.0], 4);
        assert(count($res) === 4, "Debe devolver 4 meses");
        assert($res[0] === 150.0 && $res[3] === 150.0, "Con un solo punto histórico debe proyectar ese valor constante");
        echo "[OK] testUnicoPuntoRetornaConstante\n";
    }

    public function testAmortiguamientoYRetornoALaMedia(): void
    {
        $historico = [100.0, 105.0, 98.0, 102.0, 250.0];
        $res = $this->generarPronostico($historico, 6);

        assert($res[0] < 250.0, "El primer mes proyectado debe amortiguar el pico anómalo de 250");
        assert($res[5] < $res[0], "En horizontes mayores la predicción debe converger gradualmente hacia la media histórica");
        echo "[OK] testAmortiguamientoYRetornoALaMedia\n";
    }

    public function testCotaSuperiorDeSeguridad(): void
    {
        $historico = [50.0, 60.0, 70.0, 80.0, 90.0, 100.0];
        $res = $this->generarPronostico($historico, 12);

        $pico = max($historico);
        $media = array_sum($historico) / count($historico);
        $cotaMax = max($pico * 1.1, $media * 1.3);

        foreach ($res as $val) {
            assert($val <= $cotaMax + 0.01, "Ninguna proyección puede superar la cota superior industrial");
            assert($val >= 0.0, "Ninguna proyección puede ser negativa");
        }
        echo "[OK] testCotaSuperiorDeSeguridad\n";
    }

    public function testEjemploNumericoReproducibleImpresolve(): void
    {
        // Serie real de entrenamiento (Feb-Jul 2026) del producto IMPRESOLVE en HWI
        $historico = [3.0, 16.0, 18.0, 16.0, 13.0, 17.0];
        $res = $this->generarPronostico($historico, 4);

        assert(count($res) === 4, "Debe proyectar 4 horizontes");
        foreach ($res as $val) {
            assert($val > 0.0 && $val <= 19.8, "Pronóstico IMPRESOLVE debe mantenerse acotado por C_sup = 19.8");
        }
        echo "[OK] testEjemploNumericoReproducibleImpresolve -> [" . implode(', ', $res) . "]\n";
    }

    public function runAll(): void
    {
        echo "=== EJECUTANDO PRUEBAS UNITARIAS: ProyeccionesService (PHP) ===\n";
        $this->testSerieVaciaRetornaDefecto();
        $this->testUnicoPuntoRetornaConstante();
        $this->testAmortiguamientoYRetornoALaMedia();
        $this->testCotaSuperiorDeSeguridad();
        $this->testEjemploNumericoReproducibleImpresolve();
        echo "TODAS LAS PRUEBAS DE PROYECCIONES PASARON EXITOSAMENTE (5/5).\n\n";
    }
}

if (php_sapi_name() === 'cli') {
    $suite = new ProyeccionesServiceTest();
    $suite->runAll();
}
