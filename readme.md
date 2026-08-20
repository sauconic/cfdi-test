# Generador de CFDI 4.0 (Prueba técnica)

Este proyecto genera un CFDI 4.0 de tipo Ingreso a partir de un JSON de entrada, calcula importes, IVA, subtotal y total, construye el XML y lo valida contra el XSD oficial del SAT.

## Requisitos
- PHP 7.4 o superior (con extensión DOM y libxml habilitadas)

## Instalación
1. Clona o descarga el proyecto.
2. Coloca el archivo `entrada.json` en la carpeta `input/` con la estructura indicada.
3. Descarga el XSD del SAT y colócalo en `schema/cfdv40.xsd` (o déjalo vacío para omitir validación).

## Ejecución
Desde la raíz del proyecto, ejecuta:
```bash
php index.php
