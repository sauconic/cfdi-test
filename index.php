<?php

require_once __DIR__ . '/src/Calculator/CfdiCalculator.php';
require_once __DIR__ . '/src/Xml/CfdiXmlBuilder.php';
require_once __DIR__ . '/src/Validation/CfdiValidator.php';

// leer el JSON de entrada
$inputFile = __DIR__ . '/input/entrada.json';
if (!file_exists($inputFile)) {
    die("Error: No se encuentra el archivo de entrada en 'input/entrada.json'.\n");
}
$jsonString = file_get_contents($inputFile);
$data = json_decode($jsonString, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error al decodificar JSON: " . json_last_error_msg() . "\n");
}

// calcular importes, bases e IVA
$calculator = new CfdiCalculator();
$datosCalculados = $calculator->calculate($data);

//construir el XML
$builder = new CfdiXmlBuilder();
$dom = $builder->build($datosCalculados);

//guardar el XML en output/
$outputFile = __DIR__ . '/output/cfdi.xml';
$dom->save($outputFile);
echo "XML generado en: $outputFile\n";

//validar contra el XSD
$xsdFile = __DIR__ . '/schema/cfdv40.xsd';
if (!file_exists($xsdFile)) {
    echo "Advertencia: No se encuentra el XSD en '$xsdFile'. La validación se omitirá.\n";
} else {
    $validator = new CfdiValidator();
    $isValid = $validator->validate($dom, $xsdFile);
    if ($isValid) {
        echo "El XML es válido según el XSD del SAT.\n";
    } else {
        echo "El XML NO es válido. Errores:\n";
        foreach ($validator->getErrors() as $error) {
            echo "  - $error\n";
        }
    }
}

// Mostrar resumen de totales
echo sprintf(
    "Subtotal: %.2f | Impuestos: %.2f | Total: %.2f\n",
    $datosCalculados['_subtotal'],
    $datosCalculados['_totalImpuestos'],
    $datosCalculados['_total']
);