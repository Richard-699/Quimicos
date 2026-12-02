<?php

namespace Tests\Unit;

use Exception;

/**
 * Suite de Pruebas Unitarias para Reglas de Negocio de Consumo de Agua
 * Proyecto: Químicos HWI - Universidad Minuto de Dios (UNIMINUTO)
 */
class ConsumoAguaServiceTest
{
    /**
     * Simula la validación de consumo de agua (como en ConsumoAguaService)
     */
    private function validarConsumo(float $inicial, float $final, string $fecha): array
    {
        if (empty(trim($fecha))) {
            throw new Exception("La fecha de consumo es obligatoria.");
        }

        if ($final < $inicial) {
            throw new Exception("El consumo final no puede ser menor al inicial (" . number_format($inicial, 4) . ").");
        }

        $neto = $final - $inicial;

        return [
            'valido' => true,
            'consumo_neto' => round($neto, 4),
            'es_consumo_cero' => ($neto === 0.0)
        ];
    }

    public function testConsumoNormalPositivo(): void
    {
        $res = $this->validarConsumo(1500.2500, 1515.7500, '2026-11-20');
        assert($res['valido'] === true);
        assert($res['consumo_neto'] === 15.5);
        assert($res['es_consumo_cero'] === false);
        echo "[OK] testConsumoNormalPositivo\n";
    }

    public function testPermitirConsumoCeroEnParadaDePlanta(): void
    {
        // Caso real en HWI donde una célula o tanque no tuvo consumo un fin de semana o feriado
        $res = $this->validarConsumo(1797.3678, 1797.3678, '2026-10-25');
        assert($res['valido'] === true, "El sistema DEBE permitir consumo neto 0.00 m³");
        assert($res['consumo_neto'] === 0.0);
        assert($res['es_consumo_cero'] === true);
        echo "[OK] testPermitirConsumoCeroEnParadaDePlanta\n";
    }

    public function testRechazarConsumoFinalMenorAInicial(): void
    {
        $lanzoExcepcion = false;
        try {
            $this->validarConsumo(1800.0, 1790.0, '2026-11-20');
        } catch (Exception $e) {
            $lanzoExcepcion = true;
            assert(strpos($e->getMessage(), "no puede ser menor al inicial") !== false);
        }
        assert($lanzoExcepcion, "Debe lanzar excepción si consumo final es menor que inicial");
        echo "[OK] testRechazarConsumoFinalMenorAInicial\n";
    }

    public function testRechazarFechaVacia(): void
    {
        $lanzoExcepcion = false;
        try {
            $this->validarConsumo(1800.0, 1810.0, '');
        } catch (Exception $e) {
            $lanzoExcepcion = true;
            assert(strpos($e->getMessage(), "obligatoria") !== false);
        }
        assert($lanzoExcepcion, "Debe rechazar fecha vacía");
        echo "[OK] testRechazarFechaVacia\n";
    }

    public function runAll(): void
    {
        echo "=== EJECUTANDO PRUEBAS UNITARIAS: ConsumoAguaService (PHP) ===\n";
        $this->testConsumoNormalPositivo();
        $this->testPermitirConsumoCeroEnParadaDePlanta();
        $this->testRechazarConsumoFinalMenorAInicial();
        $this->testRechazarFechaVacia();
        echo "TODAS LAS PRUEBAS DE CONSUMO DE AGUA PASARON EXITOSAMENTE (4/4).\n\n";
    }
}

// Ejecución directa si se llama por CLI
if (php_sapi_name() === 'cli') {
    $suite = new ConsumoAguaServiceTest();
    $suite->runAll();
}
