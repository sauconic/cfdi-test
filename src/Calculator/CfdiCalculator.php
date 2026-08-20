<?php

class CfdiCalculator
{
    /*
        Recibe el array del JSON y agrega los conceptos _importe, _base e _IVA. Calcula _subtotal, _totalImpuestos y _total.
     */
    public function calculate(array $data): array
    {
        $subtotal = 0.0;
        $totalImp = 0.0;

        foreach ($data['conceptos'] as &$concepto) {
            $cantidad = (float) $concepto['cantidad'];
            $valorUnitario = (float) $concepto['valorUnitario'];
            $importe = $cantidad * $valorUnitario;
            $concepto['_importe'] = $importe;

            // Objeto de impuesto = importe (sin IVA)
            $base = $importe;
            $tasaIVA = (float) $concepto['iva'];
            $iva = $base * $tasaIVA;
            $concepto['_base'] = $base;
            $concepto['_iva'] = $iva;

            $subtotal += $importe;
            $totalImp += $iva;
        }
        unset($concepto);

        // guardamos los totales en el array para despues pasarlos al builder
        $data['_subtotal'] = $subtotal;
        $data['_totalImpuestos'] = $totalImp;
        $data['_total'] = $subtotal + $totalImp;

        return $data;
    }
}