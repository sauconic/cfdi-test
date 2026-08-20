<?php

class CfdiValidator
{
    private array $errors = [];

    /**
     * Valida el DOMDocument contra el XSD del SAT.
     *
     * @param DOMDocument $dom
     * @param string $xsdPath Ruta al archivo cfdv40.xsd
     * @return bool
     */
    public function validate(DOMDocument $dom, string $xsdPath): bool
    {
        // Limpiar errores previos de libxml
        libxml_use_internal_errors(true);
        libxml_clear_errors();

        $isValid = $dom->schemaValidate($xsdPath);

        if (!$isValid) {
            $errors = libxml_get_errors();
            foreach ($errors as $error) {
                $this->errors[] = sprintf(
                    '[%s] Línea %d, Columna %d: %s',
                    $error->level === LIBXML_ERR_WARNING ? 'Advertencia' : 'Error',
                    $error->line,
                    $error->column,
                    trim($error->message)
                );
            }
            libxml_clear_errors();
        }

        return $isValid;
    }

    /**
     * Devuelve los errores de validación (si los hay).
     *
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}