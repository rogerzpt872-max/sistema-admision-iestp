<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: fpdf/fpdf.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */

/**
 * Implementación FPDF compatible y autocontenida para los reportes del sistema.
 * Soporta las funciones utilizadas por este proyecto: AddPage, Cell, Ln,
 * SetFont, SetMargins, SetAutoPageBreak, SetTextColor, SetFillColor,
 * SetY, PageNo, SetTitle, SetAuthor, Image (ignorada de forma segura) y Output.
 */
class FPDF
{
    protected string $orientation;
    protected float $w;
    protected float $h;
    protected float $lMargin = 10.0;
    protected float $rMargin = 10.0;
    protected float $tMargin = 10.0;
    protected float $bMargin = 15.0;
    protected float $x = 10.0;
    protected float $y = 10.0;
    protected bool $autoPageBreak = true;
    protected string $fontStyle = '';
    protected float $fontSize = 12.0;
    protected array $textColor = [0, 0, 0];
    protected array $fillColor = [255, 255, 255];
    protected array $drawColor = [0, 0, 0];
    protected float $lineWidth = 0.2;
    protected string $aliasNbPages = '{nb}';
    protected array $pages = [];
    protected int $page = 0;
    protected string $title = '';
    protected string $author = '';
    protected bool $inHeader = false;
    protected bool $inFooter = false;
    protected bool $finalized = false;

    public function __construct(string $orientation = 'P', string $unit = 'mm', string|array $size = 'A4')
    {
        $this->orientation = strtoupper($orientation) === 'L' ? 'L' : 'P';
        [$pw, $ph] = $this->pageSize($size);
        if ($this->orientation === 'L') {
            [$pw, $ph] = [$ph, $pw];
        }
        $this->w = $pw;
        $this->h = $ph;
    }

    protected function pageSize(string|array $size): array
    {
        if (is_array($size) && count($size) >= 2) {
            return [(float)$size[0], (float)$size[1]];
        }
        return [210.0, 297.0];
    }

    public function SetTitle(string $title, bool $isUTF8 = false): void { $this->title = $title; }
    public function SetAuthor(string $author, bool $isUTF8 = false): void { $this->author = $author; }

    public function SetMargins(float $left, float $top, ?float $right = null): void
    {
        $this->lMargin = $left;
        $this->tMargin = $top;
        $this->rMargin = $right ?? $left;
        $this->x = $left;
        $this->y = $top;
    }

    public function SetAutoPageBreak(bool $auto, float $margin = 0): void
    {
        $this->autoPageBreak = $auto;
        $this->bMargin = $margin;
    }

    public function AddPage(string $orientation = '', string|array $size = '', int $rotation = 0): void
    {
        if ($this->page > 0 && !$this->inFooter) {
            $this->inFooter = true;
            $this->Footer();
            $this->inFooter = false;
        }

        $this->page++;
        $this->pages[$this->page] = '';
        $this->x = $this->lMargin;
        $this->y = $this->tMargin;

        $this->inHeader = true;
        $this->Header();
        $this->inHeader = false;
    }

    public function Header(): void {}
    public function Footer(): void {}
    public function PageNo(): int { return $this->page; }

    public function SetFont(string $family, string $style = '', float $size = 0): void
    {
        $this->fontStyle = strtoupper($style);
        if ($size > 0) $this->fontSize = $size;
    }

    public function SetTextColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->textColor = [$r, $g ?? $r, $b ?? $r];
    }

    public function SetFillColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->fillColor = [$r, $g ?? $r, $b ?? $r];
    }

    public function SetDrawColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->drawColor = [$r, $g ?? $r, $b ?? $r];
    }

    public function SetLineWidth(float $width): void
    {
        $this->lineWidth = max(0.0, $width);
    }

    public function AliasNbPages(string $alias = '{nb}'): void
    {
        $this->aliasNbPages = $alias;
    }

    public function GetX(): float
    {
        return $this->x;
    }

    public function GetY(): float
    {
        return $this->y;
    }

    /**
     * Compatibilidad con la API clásica de FPDF.
     * Devuelve una estimación suficientemente precisa del ancho del texto
     * para recortar contenido dentro de las celdas de los reportes.
     */
    public function GetStringWidth(string $text): float
    {
        if ($text === '') {
            return 0.0;
        }

        // La fuente base Helvetica/Arial ocupa, en promedio, cerca del 50 %
        // del tamaño tipográfico por carácter. El resultado se expresa en mm.
        $factor = str_contains($this->fontStyle, 'B') ? 0.53 : 0.50;
        return strlen($text) * $this->fontSize * 0.352777778 * $factor;
    }

    public function GetPageWidth(): float
    {
        return $this->w;
    }

    public function GetPageHeight(): float
    {
        return $this->h;
    }

    public function SetX(float $x): void
    {
        $this->x = $x >= 0 ? $x : $this->w + $x;
    }

    public function SetXY(float $x, float $y): void
    {
        $this->SetX($x);
        $this->SetY($y, false);
    }

    public function Rect(
        float $x,
        float $y,
        float $w,
        float $h,
        string $style = ''
    ): void {
        if ($this->page === 0) {
            $this->AddPage();
        }

        $xPt = $this->mmToPt($x);
        $yPt = $this->mmToPt($this->h - $y - $h);
        $wPt = $this->mmToPt($w);
        $hPt = $this->mmToPt($h);

        [$dr, $dg, $db] = array_map(
            fn($v) => $v / 255,
            $this->drawColor
        );

        [$fr, $fg, $fb] = array_map(
            fn($v) => $v / 255,
            $this->fillColor
        );

        $op = match (strtoupper($style)) {
            'F' => 'f',
            'FD', 'DF', 'B' => 'B',
            default => 'S',
        };

        $commands = sprintf(
            "%.3F %.3F %.3F RG %.3F %.3F %.3F rg %.2F w %.2F %.2F %.2F %.2F re %s\n",
            $dr,
            $dg,
            $db,
            $fr,
            $fg,
            $fb,
            $this->mmToPt($this->lineWidth),
            $xPt,
            $yPt,
            $wPt,
            $hPt,
            $op
        );

        $this->out($commands);
    }

    public function Line(
        float $x1,
        float $y1,
        float $x2,
        float $y2
    ): void {
        if ($this->page === 0) {
            $this->AddPage();
        }

        [$r, $g, $b] = array_map(
            fn($v) => $v / 255,
            $this->drawColor
        );

        $this->out(
            sprintf(
                "%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n",
                $r,
                $g,
                $b,
                $this->mmToPt($this->lineWidth),
                $this->mmToPt($x1),
                $this->mmToPt($this->h - $y1),
                $this->mmToPt($x2),
                $this->mmToPt($this->h - $y2)
            )
        );
    }

    public function MultiCell(
        float $w,
        float $h,
        string $txt,
        int|string $border = 0,
        string $align = 'J',
        bool $fill = false
    ): void {
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }

        $txt = str_replace("\r", '', $txt);
        $paragraphs = explode("\n", $txt);

        foreach ($paragraphs as $paragraph) {
            $words = preg_split('/\s+/', trim($paragraph)) ?: [];
            $line = '';

            if (empty($words)) {
                $this->Cell($w, $h, '', $border, 1, $align, $fill);
                continue;
            }

            foreach ($words as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;

                $estimatedWidthMm =
                    strlen($candidate)
                    * $this->fontSize
                    * 0.48
                    * 25.4
                    / 72.0;

                if ($estimatedWidthMm > max(1.0, $w - 2.0) && $line !== '') {
                    $this->Cell($w, $h, $line, $border, 1, $align, $fill);
                    $line = $word;
                } else {
                    $line = $candidate;
                }
            }

            if ($line !== '') {
                $this->Cell($w, $h, $line, $border, 1, $align, $fill);
            }
        }
    }

    public function SetY(float $y, bool $resetX = true): void
    {
        $this->y = $y >= 0 ? $y : $this->h + $y;
        if ($resetX) $this->x = $this->lMargin;
    }

    public function Ln(?float $h = null): void
    {
        $this->y += $h ?? max(4.0, $this->fontSize * 0.3528 * 1.2);
        $this->x = $this->lMargin;
    }

    public function Cell(float $w, float $h = 0, string $txt = '', int|string $border = 0, int $ln = 0, string $align = '', bool $fill = false, string $link = ''): void
    {
        if ($this->page === 0) $this->AddPage();
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        if ($h <= 0) $h = max(5.0, $this->fontSize * 0.3528 * 1.2);
        if (
            $this->autoPageBreak
            && !$this->inHeader
            && !$this->inFooter
            && $this->y + $h > $this->h - $this->bMargin
        ) {
            $this->AddPage();
        }

        $xPt = $this->mmToPt($this->x);
        $yTopPt = $this->mmToPt($this->h - $this->y);
        $wPt = $this->mmToPt($w);
        $hPt = $this->mmToPt($h);

        if ($fill) {
            [$r,$g,$b] = array_map(fn($v) => $v / 255, $this->fillColor);
            $this->out(sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n", $r,$g,$b,$xPt,$yTopPt-$hPt,$wPt,$hPt));
        }
        if ($border) {
            [$dr, $dg, $db] = array_map(
                fn($v) => $v / 255,
                $this->drawColor
            );

            $this->out(
                sprintf(
                    "%.3F %.3F %.3F RG %.2F w %.2F %.2F %.2F %.2F re S\n",
                    $dr,
                    $dg,
                    $db,
                    $this->mmToPt($this->lineWidth),
                    $xPt,
                    $yTopPt - $hPt,
                    $wPt,
                    $hPt
                )
            );
        }

        $fontKey = str_contains($this->fontStyle, 'B') ? 'F2' : 'F1';
        [$tr,$tg,$tb] = array_map(fn($v) => $v / 255, $this->textColor);
        $safe = $this->escapeText($txt);
        $estimated = strlen($txt) * $this->fontSize * 0.48;
        $tx = $xPt + 2.0;
        if (strtoupper($align) === 'C') $tx = $xPt + max(1.0, ($wPt - $estimated) / 2);
        elseif (strtoupper($align) === 'R') $tx = $xPt + max(1.0, $wPt - $estimated - 2.0);
        $ty = $yTopPt - $hPt + max(2.0, ($hPt - $this->fontSize) / 2 + 2.0);
        $this->out(sprintf("BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n", $fontKey,$this->fontSize,$tr,$tg,$tb,$tx,$ty,$safe));

        $this->x += $w;
        if ($ln > 0) {
            $this->y += $h;
            $this->x = $this->lMargin;
        }
    }

    public function Image(string $file, ?float $x = null, ?float $y = null, float $w = 0, float $h = 0, string $type = '', string $link = ''): void
    {
        // Se ignora de forma segura si la imagen no puede incrustarse.
        // Los reportes siguen generándose correctamente sin el logotipo.
    }

    protected function out(string $s): void
    {
        $this->pages[$this->page] .= $s;
    }

    protected function mmToPt(float $mm): float { return $mm * 72.0 / 25.4; }

    protected function escapeText(string $text): string
    {
        $text = str_replace(["\\", "(", ")", "\r", "\n"], ["\\\\", "\\(", "\\)", " ", " "], $text);
        return $text;
    }

    public function Output(string $dest = '', string $name = '', bool $isUTF8 = false): string
    {
        if ($this->page === 0) {
            $this->AddPage();
        }

        if (!$this->finalized) {
            $this->inFooter = true;
            $this->Footer();
            $this->inFooter = false;
            $this->finalized = true;
        }

        $pdf = $this->buildPdf();

        if ($this->aliasNbPages !== '') {
            $pdf = str_replace(
                $this->aliasNbPages,
                (string) count($this->pages),
                $pdf
            );
        }
        $dest = strtoupper($dest ?: 'I');
        $name = $name ?: 'document.pdf';

        if ($dest === 'S') return $pdf;
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Length: ' . strlen($pdf));
            header('Content-Disposition: ' . ($dest === 'D' ? 'attachment' : 'inline') . '; filename="' . basename($name) . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
        }
        echo $pdf;
        return '';
    }

    protected function buildPdf(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $next = 5;
        $pageObjects = [];
        foreach ($this->pages as $content) {
            $pageObj = $next++;
            $streamObj = $next++;
            $kids[] = $pageObj . ' 0 R';
            $pageObjects[] = [$pageObj, $streamObj, $content];
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        foreach ($pageObjects as [$pageObj,$streamObj,$content]) {
            $media = sprintf('[0 0 %.2F %.2F]', $this->mmToPt($this->w), $this->mmToPt($this->h));
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox ' . $media . ' /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $streamObj . ' 0 R >>';
            $objects[$streamObj] = "<< /Length " . strlen($content) . ">>\nstream\n" . $content . "endstream";
        }
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i=1; $i<=$max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $info = '';
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}