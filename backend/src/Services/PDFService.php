<?php

namespace App\Services;

use App\Repositories\CitaDAO;

/**
 * PDFService — Genera PDFs sencillos para recursos del sistema.
 *
 * Implementación mínima: genera un PDF de una sola página con texto
 * usando fuentes Type1 (Helvetica). Convierte UTF-8 a CP1252 para
 * evitar problemas con acentos (se usa iconv con //TRANSLIT).
 *
 * Nota: Diseño intencionalmente simple para no añadir librerías externas
 * ni cambiar dependencias del proyecto.
 */
class PDFService
{
    public function __construct()
    {
    }

    /**
     * Genera un PDF para la fila cruda de una cita (array asociativo tal como
     * devuelve CitaDAO::findRawById o findAllRaw rows). Devuelve la ruta absoluta
     * del archivo generado.
     *
     * @param array $cita
     * @return string Ruta absoluta al PDF generado
     * @throws \RuntimeException
     */
    public function generarPdfCita(array $cita): string
    {
        // Preparar líneas de texto (intencionalmente simples)
        $lines = [];
        $id = $cita['id_cita'] ?? ($cita['id'] ?? '');
        $lines[] = "CITA #" . $id;
        $lines[] = "Fecha/Hora: " . ($cita['fecha_hora'] ?? '');
        $lines[] = "Paciente: " . ($cita['nombre_paciente'] ?? ($cita['nombre'] ?? ''));
        $lines[] = "Tratamiento: " . ($cita['nombre_tratamiento'] ?? '');
        $lines[] = "Dentista: " . ($cita['nombre_dentista'] ?? 'N/A');
        $lines[] = "Duración (min): " . ($cita['duracion'] ?? '');
        $lines[] = "Estado: " . ($cita['estado'] ?? '');
        $lines[] = "Pago: " . (($cita['estado_pago'] ?? null) ? ($cita['estado_pago'] . ' - ' . ($cita['monto_pagado'] ?? '0')) : 'N/A');
        $lines[] = "Notas: " . ($cita['notas'] ?? '');

        // Convertir a CP1252 para Type1 fonts (intentar transliterar)
        foreach ($lines as &$line) {
            $converted = @iconv('UTF-8', 'CP1252//TRANSLIT', (string)$line);
            if ($converted === false) {
                // fallback a texto crudo si iconv no está disponible
                $converted = $line;
            }
            $line = $converted;
        }
        unset($line);

        // Construir stream de contenido PDF (operaciones básicas de texto)
        $stream = "BT\n/F1 12 Tf\n72 750 Td\n";
        foreach ($lines as $i => $ln) {
            // escapar paréntesis y backslash
            $s = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $ln);
            $stream .= "({$s}) Tj\n";
            // bajar 16 puntos para la siguiente línea
            $stream .= "0 -16 Td\n";
        }
        $stream .= "ET\n";

        $streamLen = strlen($stream);

        // Objetos PDF
        $objs = [];
        $objs[] = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n"; // header (obj 0 placeholder)

        // 1 Catalog
        $objs[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        // 2 Pages
        $objs[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        // 3 Page
        $objs[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        // 4 Content stream
        $objs[] = "4 0 obj\n<< /Length {$streamLen} >>\nstream\n{$stream}endstream\nendobj\n";
        // 5 Font
        $objs[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        // Calcular offsets
        $offsets = [];
        $pos = 0;
        foreach ($objs as $idx => $content) {
            $offsets[$idx] = $pos;
            $pos += strlen($content);
        }

        // Ensamblar archivo
        $pdf = '';
        foreach ($objs as $content) {
            $pdf .= $content;
        }

        // Construir xref
        $xrefPos = strlen($pdf);
        $numObjs = count($objs);
        $pdf .= "xref\n0 {$numObjs}\n";
        // entrada 0 especial
        $pdf .= sprintf("%010d %05d f \n", 0, 65535);
        for ($i = 1; $i < $numObjs; $i++) {
            $pdf .= sprintf("%010d %05d n \n", $offsets[$i], 0);
        }

        // trailer
        $pdf .= "trailer\n<< /Size {$numObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        // Guardar en storage/backend/pdf
        $baseDir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pdfs';
        $baseDir = realpath($baseDir) ?: $baseDir;
        if (!is_dir($baseDir)) {
            if (!@mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
                throw new \RuntimeException('No se pudo crear el directorio para almacenar PDFs: ' . $baseDir);
            }
        }

        $filename = sprintf('cita_%s_%s.pdf', $id, date('YmdHis'));
        $fullpath = $baseDir . DIRECTORY_SEPARATOR . $filename;

        $written = @file_put_contents($fullpath, $pdf);
        if ($written === false) {
            throw new \RuntimeException('No se pudo escribir el archivo PDF en: ' . $fullpath);
        }

        return $fullpath;
    }

    /**
     * Genera un PDF multipágina que contiene una cita por página.
     *
     * @param array $citas Array de filas crudas (cada una como en findAllRaw())
     * @return string Ruta absoluta al PDF generado
     * @throws \RuntimeException
     */
    public function generarPdfMultipage(array $citas): string
    {
        if (empty($citas)) {
            throw new \RuntimeException('No hay citas para incluir en el PDF.');
        }

        // Preparar streams por página
        $pageStreams = [];
        foreach ($citas as $cita) {
            $lines = [];
            $id = $cita['id_cita'] ?? ($cita['id'] ?? '');
            $lines[] = "CITA #" . $id;
            $lines[] = "Fecha/Hora: " . ($cita['fecha_hora'] ?? '');
            $lines[] = "Paciente: " . ($cita['nombre_paciente'] ?? ($cita['nombre'] ?? ''));
            $lines[] = "Tratamiento: " . ($cita['nombre_tratamiento'] ?? '');
            $lines[] = "Dentista: " . ($cita['nombre_dentista'] ?? 'N/A');
            $lines[] = "Duración (min): " . ($cita['duracion'] ?? '');
            $lines[] = "Estado: " . ($cita['estado'] ?? '');
            $lines[] = "Pago: " . (($cita['estado_pago'] ?? null) ? ($cita['estado_pago'] . ' - ' . ($cita['monto_pagado'] ?? '0')) : 'N/A');
            $lines[] = "Notas: " . ($cita['notas'] ?? '');

            foreach ($lines as &$line) {
                $converted = @iconv('UTF-8', 'CP1252//TRANSLIT', (string)$line);
                if ($converted === false) {
                    $converted = $line;
                }
                $line = $converted;
            }
            unset($line);

            $stream = "BT\n/F1 12 Tf\n72 750 Td\n";
            foreach ($lines as $i => $ln) {
                $s = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $ln);
                $stream .= "({$s}) Tj\n";
                $stream .= "0 -16 Td\n";
            }
            $stream .= "ET\n";

            $pageStreams[] = $stream;
        }

        // Construir objetos PDF
        $objs = [];
        $objs[] = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n"; // índice 0

        // 1 Catalog
        $objs[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

        // 2 Pages (Kids se completará dinámicamente)
        $numPages = count($pageStreams);
        $kids = [];
        for ($i = 0; $i < $numPages; $i++) {
            // Page object numbers empiezan en 3 y ocupan espacios pares (3,5,7...)
            $pageObjNum = 3 + $i * 2;
            $kids[] = $pageObjNum . ' 0 R';
        }
        $kidsStr = '[' . implode(' ', $kids) . ']';
        $objs[] = "2 0 obj\n<< /Type /Pages /Kids {$kidsStr} /Count {$numPages} >>\nendobj\n";

        // Agregar pares Page/Content
        $contentObjIndexBase = 4; // no usado directamente, calculado
        for ($i = 0; $i < $numPages; $i++) {
            $pageObjNum = 3 + $i * 2;
            $contentObjNum = $pageObjNum + 1; // contenido sigue a la página
            $stream = $pageStreams[$i];
            $streamLen = strlen($stream);

            // Page obj: referencia al contentObjNum y a la fuente (font será al final)
            // Font obj número será: 3 + N*2 (último objeto)
            // Pero lo colocaremos al final; aquí referenciamos /Font << /F1 FONT_OBJ 0 R >>
            // Usaremos placeholder y calcularemos fontObjNum luego
            $objs[$pageObjNum] = "$pageObjNum 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents {$contentObjNum} 0 R /Resources << /Font << /F1 %FONT_OBJ% 0 R >> >> >>\nendobj\n";

            // Content obj goes into sequential position index = contentObjNum
            $objs[$contentObjNum] = "$contentObjNum 0 obj\n<< /Length {$streamLen} >>\nstream\n{$stream}endstream\nendobj\n";
        }

        // Font obj index
        $fontObjNum = 3 + $numPages * 2;
        $objs[$fontObjNum] = "$fontObjNum 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        // Ahora reemplazar %FONT_OBJ% en las páginas con el número real
        foreach ($objs as $idx => $content) {
            if (is_string($content) && strpos($content, '%FONT_OBJ%') !== false) {
                $objs[$idx] = str_replace('%FONT_OBJ%', $fontObjNum, $content);
            }
        }

        // Reindex objs to ensure continuous numeric indexes starting at 0
        ksort($objs); // aseguramos orden por índices
        // Rebuild linear array (index positions used to compute offsets must match their array keys)
        $linear = [];
        foreach ($objs as $content) {
            $linear[] = $content;
        }

        // Calcular offsets
        $offsets = [];
        $pos = 0;
        foreach ($linear as $idx => $content) {
            $offsets[$idx] = $pos;
            $pos += strlen($content);
        }

        // Ensamblar pdf
        $pdf = '';
        foreach ($linear as $content) {
            $pdf .= $content;
        }

        // Calcular xref: número de objetos = count(linear)
        $numObjs = count($linear);
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 {$numObjs}\n";
        // entry 0
        $pdf .= sprintf("%010d %05d f \n", 0, 65535);
        for ($i = 1; $i < $numObjs; $i++) {
            $pdf .= sprintf("%010d %05d n \n", $offsets[$i], 0);
        }

        $pdf .= "trailer\n<< /Size {$numObjs} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        // Guardar
        $baseDir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pdfs';
        $baseDir = realpath($baseDir) ?: $baseDir;
        if (!is_dir($baseDir)) {
            if (!@mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
                throw new \RuntimeException('No se pudo crear el directorio para almacenar PDFs: ' . $baseDir);
            }
        }

        $filename = sprintf('citas_all_%s.pdf', date('YmdHis'));
        $fullpath = $baseDir . DIRECTORY_SEPARATOR . $filename;
        $written = @file_put_contents($fullpath, $pdf);
        if ($written === false) {
            throw new \RuntimeException('No se pudo escribir el archivo PDF en: ' . $fullpath);
        }

        return $fullpath;
    }
}

