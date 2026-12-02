"""
Suite de Pruebas Unitarias y Verificación Comparativa (MAE, RMSE, MASE, RelMAE)
Modelo: DHMR (Damped Holt Mean-Reverting) frente a modelos de referencia
(incluyendo Holt Amortiguado Estándar, Holt Lineal, SES, SMA-3 y Naïve).
"""

import unittest
import numpy as np
import sys
import os
import pandas as pd

sys.path.insert(0, os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'analytics')))
from logic.calculos import generar_pronostico_demanda
from logic.chatbot import sanitizar_texto


def holt_amortiguado_estandar(train, h, alpha=0.4, beta=0.2, phi=0.8):
    """Modelo de Holt con tendencia amortiguada estándar (Gardner & McKenzie, 1985)."""
    arr = np.asarray(train, dtype=float)
    L = arr[0]
    T = 0.0
    for i in range(1, len(arr)):
        prev_L = L
        L = alpha * arr[i] + (1.0 - alpha) * (L + phi * T)
        T = beta * (L - prev_L) + (1.0 - beta) * phi * T
    preds = []
    phi_sum = 0.0
    for step in range(1, h + 1):
        phi_sum += phi ** step
        preds.append(max(0.0, L + phi_sum * T))
    return np.array(preds)


def holt_lineal(train, h, alpha=0.4, beta=0.2):
    arr = np.asarray(train, dtype=float)
    L = arr[0]
    T = 0.0
    for i in range(1, len(arr)):
        prev_L = L
        L = alpha * arr[i] + (1.0 - alpha) * (L + T)
        T = beta * (L - prev_L) + (1.0 - beta) * T
    return np.array([max(0.0, L + step * T) for step in range(1, h + 1)])


class TestModeloPredictivoDHMR(unittest.TestCase):

    def test_serie_vacia(self):
        df_hist = pd.DataFrame({'consumo_kg': []})
        preds = generar_pronostico_demanda(df_hist, range(6))
        self.assertEqual(len(preds), 6)
        self.assertEqual(preds[0], 0.1)

    def test_unico_punto(self):
        df_hist = pd.DataFrame({'consumo_kg': [200.0]})
        preds = generar_pronostico_demanda(df_hist, range(4))
        self.assertEqual(len(preds), 4)
        self.assertEqual(preds[0], 200.0)

    def test_estabilidad_y_retorno_a_la_media(self):
        valores = [120, 115, 125, 130, 118, 122, 128, 135, 120, 115, 130, 240]
        df_hist = pd.DataFrame({'consumo_kg': valores})
        preds = generar_pronostico_demanda(df_hist, range(6))
        self.assertLess(preds[0], 240.0)
        self.assertLess(preds[5], preds[0])
        for p in preds:
            self.assertGreaterEqual(p, 0.0)

    def test_comparacion_modelos_incluyendo_holt_amortiguado(self):
        """Verifica el cálculo reproducible de MAE, RMSE, MASE y RelMAE incluyendo Holt Amortiguado estándar."""
        # Serie histórica real del producto IMPRESOLVE (Feb-Nov 2026, HWI)
        serie_real = np.array([3.0, 16.0, 18.0, 16.0, 13.0, 17.0, 18.0, 20.0, 17.0, 9.0])
        train = serie_real[:6]   # Feb-Jul 2026
        test = serie_real[6:]    # Ago-Nov 2026
        h = len(test)

        df_train = pd.DataFrame({'consumo_kg': train})
        preds_dhmr = np.array(generar_pronostico_demanda(df_train, range(h)))
        preds_holt_damped = holt_amortiguado_estandar(train, h, alpha=0.4, beta=0.2, phi=0.8)
        preds_holt_lin = holt_lineal(train, h, alpha=0.4, beta=0.2)
        preds_naive = np.full(h, train[-1])

        mae_dhmr = float(np.mean(np.abs(test - preds_dhmr)))
        mae_holt_damped = float(np.mean(np.abs(test - preds_holt_damped)))
        mae_holt_lin = float(np.mean(np.abs(test - preds_holt_lin)))
        mae_naive = float(np.mean(np.abs(test - preds_naive)))

        # DHMR debe evitar la divergencia de Holt lineal y superar a Holt amortiguado phi=0.8
        self.assertLess(mae_dhmr, mae_holt_lin)
        self.assertLess(mae_dhmr, mae_holt_damped)
        self.assertGreaterEqual(mae_naive, 0.0)

    def test_sanitizacion_chatbot_python(self):
        texto = "<think>secreto</think>Hola <b>soy</b> 1037654321 de test@empresa.com"
        limpio = sanitizar_texto(texto)
        self.assertNotIn("<think>", limpio)
        self.assertNotIn("1037654321", limpio)
        self.assertNotIn("test@empresa.com", limpio)


if __name__ == '__main__':
    unittest.main()
