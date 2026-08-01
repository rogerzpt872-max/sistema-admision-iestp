<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: reportes_lib/comun.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

declare(strict_types=1);

require_once __DIR__ . '/../fpdf/fpdf.php';

function rptTexto(?string $texto): string
{
    $texto = (string)($texto ?? '');
    if (function_exists('iconv')) {
        $convertido = @iconv('UTF-8', 'windows-1252//TRANSLIT', $texto);
        if ($convertido !== false) {
            return $convertido;
        }
    }
    return $texto;
}

function rptConfiguracion(PDO $pdo): array
{
    try {
        $fila = $pdo->query("SELECT nombre_institucion,nombre_sistema,direccion,telefono,correo,pagina_web,logo FROM configuracion ORDER BY id_configuracion LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $fila = false;
    }

    return $fila ?: [
        'nombre_institucion' => 'IESTP HUANCANÉ',
        'nombre_sistema' => 'Sistema de Admisión',
        'direccion' => 'Huancané - Puno - Perú',
        'telefono' => '',
        'correo' => '',
        'pagina_web' => '',
        'logo' => 'assets/img/logo.png',
    ];
}

class ReportePDF extends FPDF
{
    public string $institucion = 'IESTP HUANCANÉ';
    public string $tituloReporte = 'Reporte';
    public string $subtitulo = '';
    public string $usuario = 'Sistema';
    public ?string $logoFisico = null;

    public function Header(): void
    {
        if ($this->logoFisico && is_file($this->logoFisico)) {
            $this->Image($this->logoFisico, 10, 7, 16, 16);
        }

        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(7, 63, 134);
        $this->Cell(0, 6, rptTexto($this->institucion), 0, 1, 'C');
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(20, 33, 61);
        $this->Cell(0, 6, rptTexto($this->tituloReporte), 0, 1, 'C');

        if ($this->subtitulo !== '') {
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(90, 105, 125);
            $this->Cell(0, 5, rptTexto($this->subtitulo), 0, 1, 'C');
        }

        $this->SetDrawColor(7, 84, 154);
        $this->Line(10, 28, $this->w - 10, 28);
        $this->Ln(5);
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetDrawColor(210, 220, 232);
        $this->Line(10, $this->GetY(), $this->w - 10, $this->GetY());
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(90, 105, 125);
        $this->Cell(0, 5, rptTexto('Generado por: ' . $this->usuario . ' | ' . date('d/m/Y H:i')), 0, 0, 'L');
        $this->Cell(0, 5, rptTexto('Página ' . $this->PageNo() . '/{nb}'), 0, 0, 'R');
    }

    public function encabezadoTabla(array $titulos, array $anchos): void
    {
        $this->SetFillColor(7, 84, 154);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 7);
        foreach ($titulos as $i => $titulo) {
            $this->Cell($anchos[$i], 7, rptTexto((string)$titulo), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(20, 33, 61);
        $this->SetFont('Arial', '', 7);
    }

    public function fila(array $datos, array $anchos, array $alineaciones = []): void
    {
        if ($this->GetY() > $this->h - 20) {
            $this->AddPage();
        }
        foreach ($datos as $i => $dato) {
            $alineacion = $alineaciones[$i] ?? 'L';
            $texto = rptTexto((string)$dato);
            if ($this->GetStringWidth($texto) > $anchos[$i] - 2) {
                while ($texto !== '' && $this->GetStringWidth($texto . '...') > $anchos[$i] - 2) {
                    $texto = substr($texto, 0, -1);
                }
                $texto .= '...';
            }
            $this->Cell($anchos[$i], 6, $texto, 1, 0, $alineacion);
        }
        $this->Ln();
    }
}

function rptCrearPdf(PDO $pdo, string $titulo, string $orientacion = 'L'): ReportePDF
{
    $config = rptConfiguracion($pdo);
    $pdf = new ReportePDF($orientacion, 'mm', 'A4');
    $pdf->AliasNbPages();
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(true, 16);
    $pdf->institucion = (string)($config['nombre_institucion'] ?? 'IESTP HUANCANÉ');
    $pdf->tituloReporte = $titulo;
    $pdf->usuario = is_array($_SESSION['usuario'] ?? null)
        ? (string)(($_SESSION['usuario']['nombre_completo'] ?? $_SESSION['usuario']['usuario'] ?? 'Sistema'))
        : (string)($_SESSION['nombre_completo'] ?? $_SESSION['usuario'] ?? 'Sistema');

    $logo = (string)($config['logo'] ?? 'assets/img/logo.png');
    $logo = ltrim(str_replace('\\', '/', $logo), '/');
    $fisico = dirname(__DIR__) . '/' . $logo;
    if (!is_file($fisico)) {
        $fisico = dirname(__DIR__) . '/assets/img/logo.png';
    }
    $pdf->logoFisico = is_file($fisico) ? $fisico : null;
    return $pdf;
}
