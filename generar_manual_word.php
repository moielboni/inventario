<?php
/**
 * Script para generar Manual de Usuario en formato Word
 * Convierte MANUAL_USUARIO.md a .docx con índice y estilos
 */

// Leer el archivo Markdown
$markdown = file_get_contents(__DIR__ . '/docs/MANUAL_USUARIO.md');

// Crear inicio del documento HTML que Word puede importar
$html = '<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="utf-8">
    <title>Manual de Usuario - Sistema de Inventario y Ventas</title>
    <style>
        body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; line-height: 1.5; }
        h1 { font-size: 20pt; font-weight: bold; color: #2E5090; page-break-before: always; }
        h2 { font-size: 16pt; font-weight: bold; color: #2E5090; margin-top: 20pt; }
        h3 { font-size: 14pt; font-weight: bold; color: #4472C4; margin-top: 15pt; }
        h4 { font-size: 12pt; font-weight: bold; color: #4472C4; margin-top: 10pt; }
        p { margin: 6pt 0; }
        ul, ol { margin: 10pt 0; padding-left: 30pt; }
        li { margin: 3pt 0; }
        code { background-color: #F0F0F0; padding: 2pt 4pt; font-family: Consolas, monospace; }
        pre { background-color: #F5F5F5; padding: 10pt; border-left: 3pt solid #4472C4; }
        table { border-collapse: collapse; width: 100%; margin: 10pt 0; }
        th { background-color: #4472C4; color: white; padding: 8pt; border: 1pt solid #CCCCCC; }
        td { padding: 8pt; border: 1pt solid #CCCCCC; }
        .toc { page-break-after: always; }
        .toc h2 { color: #2E5090; }
        .toc ul { list-style-type: none; }
        .toc a { text-decoration: none; color: #000000; }
    </style>
</head>
<body>';

// Agregar índice manual
$html .= '<div class="toc">
<h1>Índice</h1>
<ul>
    <li>1. <a href="#inicio">Inicio de sesión</a></li>
    <li>2. <a href="#dashboard">Panel de control (Dashboard)</a></li>
    <li>3. <a href="#productos">Gestión de productos</a></li>
    <li>4. <a href="#categorias">Categorías</a></li>
    <li>5. <a href="#proveedores">Proveedores</a></li>
    <li>6. <a href="#clientes">Clientes</a></li>
    <li>7. <a href="#compras">Compras (Entradas de inventario)</a></li>
    <li>8. <a href="#pos">Punto de venta (POS)</a></li>
    <li>9. <a href="#facturacion">Facturación</a></li>
    <li>10. <a href="#gastos">Gastos/Egresos</a></li>
    <li>11. <a href="#cierre">Cierre de Caja</a></li>
    <li>12. <a href="#reportes">Reportes y análisis</a></li>
    <li>13. <a href="#configuracion">Configuración del sistema</a></li>
    <li>14. <a href="#usuarios">Gestión de usuarios</a></li>
    <li>15. <a href="#recuperacion">Recuperación de contraseña</a></li>
    <li>16. <a href="#permisos">Permisos por rol</a></li>
    <li>17. <a href="#faq">Preguntas frecuentes</a></li>
</ul>
</div>';

// Convertir Markdown a HTML básico
$lines = explode("\n", $markdown);
$inCodeBlock = false;
$inList = false;
$sectionCounter = 0;

foreach ($lines as $line) {
    $line = trim($line);
    
    // Saltar líneas vacías iniciales y el índice markdown
    if (empty($line) || strpos($line, '## Índice') !== false || 
        (preg_match('/^\d+\./', $line) && strpos($line, '[') !== false)) {
        continue;
    }
    
    // Código de bloque
    if (strpos($line, '```') === 0) {
        $inCodeBlock = !$inCodeBlock;
        $html .= $inCodeBlock ? '<pre>' : '</pre>';
        continue;
    }
    
    if ($inCodeBlock) {
        $html .= htmlspecialchars($line) . "\n";
        continue;
    }
    
    // Título principal
    if (strpos($line, '# ') === 0 && strpos($line, '## ') === false) {
        $text = trim(substr($line, 2));
        $html .= "<h1>$text</h1>";
    }
    // Títulos de sección (##)
    elseif (preg_match('/^## (\d+)\. (.+)/', $line, $matches)) {
        $number = $matches[1];
        $text = $matches[2];
        $sectionCounter++;
        $id = 'section' . $sectionCounter;
        $html .= "<h1 id='$id'>$number. $text</h1>";
    }
    // Subtítulos (###)
    elseif (strpos($line, '### ') === 0) {
        $text = trim(substr($line, 4));
        $html .= "<h2>$text</h2>";
    }
    // Sub-subtítulos (####)
    elseif (strpos($line, '#### ') === 0) {
        $text = trim(substr($line, 5));
        $html .= "<h3>$text</h3>";
    }
    // Línea horizontal
    elseif ($line === '---') {
        $html .= '<hr style="border: 1pt solid #CCCCCC; margin: 20pt 0;">';
    }
    // Listas desordenadas
    elseif (strpos($line, '- ') === 0 || strpos($line, '* ') === 0) {
        $text = trim(substr($line, 2));
        if (!$inList) {
            $html .= '<ul>';
            $inList = true;
        }
        // Procesar formato
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/`(.+?)`/', '<code>$1</code>', $text);
        $text = preg_replace('/✅/', '✅', $text);
        $text = preg_replace('/❌/', '❌', $text);
        $text = preg_replace('/👁️/', '👁️', $text);
        $html .= "<li>$text</li>";
    }
    // Listas ordenadas
    elseif (preg_match('/^\d+\. /', $line)) {
        $text = preg_replace('/^\d+\. /', '', $line);
        if (!$inList || strpos($html, '<ol>') === false) {
            if ($inList) $html .= '</ul>';
            $html .= '<ol>';
            $inList = true;
        }
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/`(.+?)`/', '<code>$1</code>', $text);
        $html .= "<li>$text</li>";
    }
    // Tabla
    elseif (strpos($line, '|') === 0) {
        static $inTable = false;
        static $isHeader = true;
        
        if (!$inTable) {
            $html .= '<table>';
            $inTable = true;
            $isHeader = true;
        }
        
        // Saltar línea separadora
        if (strpos($line, '|---') !== false || strpos($line, '|-') !== false) {
            $isHeader = false;
            continue;
        }
        
        $cells = array_map('trim', explode('|', trim($line, '|')));
        $tag = $isHeader ? 'th' : 'td';
        $html .= '<tr>';
        foreach ($cells as $cell) {
            $cell = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $cell);
            $cell = preg_replace('/✅/', '✅', $cell);
            $cell = preg_replace('/❌/', '❌', $cell);
            $cell = preg_replace('/👁️/', '👁️', $cell);
            $html .= "<$tag>$cell</$tag>";
        }
        $html .= '</tr>';
        
        if ($isHeader) $isHeader = false;
    }
    // Cerrar tabla si estamos fuera
    elseif (isset($inTable) && $inTable && strpos($line, '|') === false) {
        $html .= '</table>';
        $inTable = false;
    }
    // Texto normal
    elseif (!empty($line)) {
        if ($inList) {
            $html .= strpos($html, '<ol>') !== false ? '</ol>' : '</ul>';
            $inList = false;
        }
        
        // Procesar negritas y código inline
        $line = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $line);
        $line = preg_replace('/`(.+?)`/', '<code>$1</code>', $line);
        $line = preg_replace('/🔴/', '🔴', $line);
        $line = preg_replace('/🟡/', '🟡', $line);
        $line = preg_replace('/🟢/', '🟢', $line);
        $line = preg_replace('/✅/', '✅', $line);
        $line = preg_replace('/❌/', '❌', $line);
        
        $html .= "<p>$line</p>";
    }
}

// Cerrar listas abiertas
if ($inList) {
    $html .= '</ul>';
}

$html .= '</body></html>';

// Guardar como archivo .doc (HTML que Word puede abrir)
$outputFile = __DIR__ . '/Manual de Usuario - Sistema de Inventario.doc';
file_put_contents($outputFile, $html);

echo "✓ Manual generado exitosamente:\n";
echo "  Archivo: Manual de Usuario - Sistema de Inventario.doc\n";
echo "  Ubicación: " . $outputFile . "\n";
echo "\nNOTA: Este archivo se abrirá en Word y podrás:\n";
echo "  1. Guardarlo como .docx (Archivo > Guardar como > Word 2007-2019)\n";
echo "  2. Actualizar el índice automático si es necesario\n";
echo "  3. Ajustar estilos según tu preferencia\n";
