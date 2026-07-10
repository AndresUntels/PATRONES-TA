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
}
