<?php

// Preserve every observed path, type and index without inferring absent fields.
$root = dirname(__DIR__);
$source = file_get_contents($root.'/overleaf-mongodb-schema.txt');
$parts = preg_split('/^COLECCION: (.+)\r?\n=+\r?\n/m', $source, -1, PREG_SPLIT_DELIM_CAPTURE);
$output = "# Inventario completo del esquema observado\n\nGenerado a partir de `overleaf-mongodb-schema.txt` (2026-11-27). Los campos son una muestra observada, no un validador exhaustivo. Una colección vacía no permite deducir sus campos; los índices pueden aportar rutas adicionales. Se preservan los tipos y todos los índices, incluidos collation, TTL, sparse y filtros parciales.\n\n";
for ($i = 1; $i < count($parts); $i += 2) {
    $name = trim($parts[$i]);
    $body = $parts[$i + 1];
    preg_match('/Documentos: (\d+)/', $body, $count);
    preg_match('/CAMPOS Y TIPOS:\s*\r?\n(.*?)\r?\nINDICES:\s*\r?\n(.*)/s', $body, $sections);
    $fields = trim($sections[1] ?? '');
    $indexes = preg_replace('/\s*=+\s*$/', '', trim($sections[2] ?? ''));
    $output .= '## '.$name."\n\nDocumentos en la muestra: ".($count[1] ?? '?').".\n\n";
    if ($fields === '') {
        $output .= "Sin campos observables en la muestra. No se presupone estructura.\n\n";
    } else {
        $output .= "| Ruta | Tipo observado |\n| --- | --- |\n";
        foreach (preg_split('/\r?\n/', $fields) as $line) {
            if (preg_match('/^([^:]+): (.+)$/', $line, $match)) {
                $output .= '| `'.$match[1].'` | '.str_replace('|', '\\|', $match[2])." |\n";
            }
        }
        $output .= "\n";
    }
    $output .= "Índices originales (notación de mongosh):\n\n```javascript\n".$indexes."\n```\n\n";
}
if (! is_dir($root.'/docs')) {
    mkdir($root.'/docs');
}
file_put_contents($root.'/docs/schema-inventory.md', $output);
echo 'Documentadas '.intdiv(count($parts) - 1, 2)." colecciones.\n";
