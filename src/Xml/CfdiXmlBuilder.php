<?php

class CfdiXmlBuilder
{
    private const CFDI_NS = 'http://www.sat.gob.mx/cfd/4';
    private const XSI_NS = 'http://www.w3.org/2001/XMLSchema-instance';
    private const XSD_LOC = 'https://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd';

    private DOMDocument $dom;
    private DOMElement $root;

    // Construimos un DOMDocument completo a partir de los datos y los cálculos.

    public function build(array $data): DOMDocument
    {
        $this->dom = new DOMDocument('1.0', 'UTF-8');
        $this->dom->formatOutput = true;

        $this->createComprobante($data);
        $this->createEmisor($data['emisor']);
        $this->createReceptor($data['receptor']);
        $this->createConceptos($data['conceptos']);
        $this->createImpuestos($data);

        return $this->dom;
    }

    // ---------- Métodos privados para cada nodo ----------

    private function createComprobante(array $data): void
    {

        date_default_timezone_set('America/Merida');
        $fecha = new DateTime();
        $fechaCFDI = $fecha->format('Y-m-d\TH:i:s');

        $root = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Comprobante');
        $root->setAttributeNS(self::XSI_NS, 'xsi:schemaLocation', self::CFDI_NS . ' ' . self::XSD_LOC);
        $this->dom->appendChild($root);
        $this->root = $root;

        $comp = $data['comprobante'];
        $attrs = [
            'Version' => $comp['version'],
            'TipoDeComprobante' => $comp['tipoDeComprobante'],
            'Exportacion' => $comp['exportacion'],
            'FormaPago' => $comp['formaPago'],
            'MetodoPago' => $comp['metodoPago'],
            'TipoCambio' => $comp['tipoCambio'],
            'Moneda' => $comp['moneda'],
            //prueba con formato que el SAT acepta
            'Fecha' => $fechaCFDI,
            //'Sello' => 'jasjdahs',
            //'Certificado' => 'asdasd',
            'NoCertificado' => '00001000000403258748',
            //fin de datos de prueba
            'LugarExpedicion' => $comp['lugarExpedicion'],
            'Serie' => $comp['serie'],
            'Folio' => $comp['folio'],
            'SubTotal' => number_format($data['_subtotal'], 2, '.', ''),
            'Total' => number_format($data['_total'], 2, '.', ''),
        ];
        foreach ($attrs as $key => $value) {
            $this->root->setAttribute($key, $value);
        }
    }

    private function createEmisor(array $emisorData): void
    {
        $emisor = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Emisor');
        $emisor->setAttribute('Rfc', $emisorData['rfc']);
        $emisor->setAttribute('Nombre', $emisorData['nombre']);
        $emisor->setAttribute('RegimenFiscal', $emisorData['regimenFiscal']);
        $this->root->appendChild($emisor);
    }

    private function createReceptor(array $receptorData): void
    {
        $receptor = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Receptor');
        $receptor->setAttribute('Rfc', $receptorData['rfc']);
        $receptor->setAttribute('Nombre', $receptorData['nombre']);
        $receptor->setAttribute('RegimenFiscalReceptor', $receptorData['regimenFiscalReceptor']);
        $receptor->setAttribute('DomicilioFiscalReceptor', $receptorData['domicilioFiscalReceptor']);
        $receptor->setAttribute('UsoCFDI', $receptorData['usoCFDI']);
        $this->root->appendChild($receptor);
    }

    private function createConceptos(array $conceptos): void
    {
        $conceptosNode = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Conceptos');
        $this->root->appendChild($conceptosNode);

        foreach ($conceptos as $concepto) {
            $this->createConcepto($concepto, $conceptosNode);
        }
    }

    private function createConcepto(array $concepto, DOMElement $parent): void
    {
        $node = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Concepto');
        $node->setAttribute('Cantidad', $concepto['cantidad']);
        $node->setAttribute('ClaveUnidad', $concepto['claveUnidad']);
        $node->setAttribute('Unidad', $concepto['unidad']);
        $node->setAttribute('ValorUnitario', $concepto['valorUnitario']);
        $node->setAttribute('Importe', number_format($concepto['_importe'], 2, '.', ''));
        $node->setAttribute('ClaveProdServ', $concepto['claveProdServ']);
        $node->setAttribute('Descripcion', $concepto['descripcion']);
        $node->setAttribute('ObjetoImp', $concepto['objetoImp']);
        $parent->appendChild($node);
    }

    private function createImpuestos(array $data): void
    {
        $totalImp = $data['_totalImpuestos'];
        if ($totalImp == 0) {
            return;
        }

        $impuestosNode = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Impuestos');
        $impuestosNode->setAttribute('TotalImpuestosTrasladados', number_format($totalImp, 2, '.', ''));
        $this->root->appendChild($impuestosNode);

        $this->createTraslados($data, $impuestosNode);
    }

    private function createTraslados(array $data, DOMElement $parent): void
    {
        $trasladosNode = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Traslados');
        $parent->appendChild($trasladosNode);

        // Agrupar por tasa (en este caso todas son 0.16, pero se puede generalizar)
        $basesPorTasa = [];
        foreach ($data['conceptos'] as $concepto) {
            $tasa = (float) $concepto['iva'];
            $tasaKey = (string) $tasa;
            if (!isset($basesPorTasa[$tasaKey])) {
                $basesPorTasa[$tasaKey] = 0.0;
            }
            $basesPorTasa[$tasaKey] += $concepto['_base'];
        }

        // Para cada tasa, crear un nodo Traslado
        foreach ($basesPorTasa as $tasa => $baseTotal) {
            $ivaTotal = $baseTotal * $tasa;
            $traslado = $this->dom->createElementNS(self::CFDI_NS, 'cfdi:Traslado');
            $traslado->setAttribute('Base', number_format($baseTotal, 2, '.', ''));
            $traslado->setAttribute('Impuesto', '002'); // IVA
            $traslado->setAttribute('TipoFactor', 'Tasa');
            $traslado->setAttribute('TasaOCuota', number_format($tasa, 6, '.', ''));
            $traslado->setAttribute('Importe', number_format($ivaTotal, 2, '.', ''));
            $trasladosNode->appendChild($traslado);
        }
    }
}