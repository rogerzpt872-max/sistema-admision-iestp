<?php
/**
 * Archivo del Sistema de Admisión IESTP Huancané.
 * Ruta: administracion/respaldos/funciones.php
 * Función: implementa la lógica, validaciones o presentación del módulo correspondiente.
 * Seguridad: se recomienda mantener consultas preparadas, validación de sesión y escape de salida.
 */


declare(strict_types=1);

function directorioRespaldos(): string
{
    $ruta = __DIR__ . '/../../storage/respaldos';
    if (!is_dir($ruta) && !mkdir($ruta, 0775, true) && !is_dir($ruta)) {
        throw new RuntimeException('No se pudo crear la carpeta de respaldos.');
    }
    return $ruta;
}

function nombreSeguroRespaldo(string $nombre): string
{
    $nombre = basename($nombre);
    if (!preg_match('/^admision_[a-z]+_\d{8}_\d{6}_[a-f0-9]{6}\.sql$/', $nombre)) {
        throw new RuntimeException('Nombre de respaldo no válido.');
    }
    return $nombre;
}

function listarRespaldos(): array
{
    $ruta = directorioRespaldos();
    $archivos = glob($ruta . '/admision_*.sql') ?: [];
    $resultado = [];
    foreach ($archivos as $archivo) {
        if (!is_file($archivo)) continue;
        $resultado[] = [
            'nombre' => basename($archivo),
            'tamano' => (int) filesize($archivo),
            'fecha' => (int) filemtime($archivo),
        ];
    }
    usort($resultado, static fn(array $a, array $b): int => $b['fecha'] <=> $a['fecha']);
    return $resultado;
}

function literalSql(PDO $pdo, mixed $valor): string
{
    if ($valor === null) return 'NULL';
    if (is_bool($valor)) return $valor ? '1' : '0';
    return $pdo->quote((string) $valor);
}

function crearRespaldoSql(PDO $pdo, string $tipo): array
{
    if (!in_array($tipo, ['completo', 'estructura', 'datos'], true)) {
        throw new RuntimeException('Tipo de respaldo no válido.');
    }

    $ruta = directorioRespaldos();
    $nombre = sprintf('admision_%s_%s_%s.sql', $tipo, date('Ymd_His'), substr(bin2hex(random_bytes(4)), 0, 6));
    $destino = $ruta . '/' . $nombre;
    $fh = fopen($destino, 'xb');
    if ($fh === false) throw new RuntimeException('No se pudo crear el archivo de respaldo.');

    try {
        fwrite($fh, "-- Sistema de Admisión IESTP\n");
        fwrite($fh, "-- Respaldo {$tipo} generado: " . date('Y-m-d H:i:s') . "\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tablas = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
        foreach ($tablas as $fila) {
            $tabla = (string) $fila[0];
            $tablaEsc = str_replace('`', '``', $tabla);

            if ($tipo !== 'datos') {
                $crear = $pdo->query("SHOW CREATE TABLE `{$tablaEsc}`")->fetch(PDO::FETCH_NUM);
                fwrite($fh, "DROP TABLE IF EXISTS `{$tablaEsc}`;\n" . (string)($crear[1] ?? '') . ";\n\n");
            }

            if ($tipo !== 'estructura') {
                $stmt = $pdo->query("SELECT * FROM `{$tablaEsc}`");
                $columnas = null;
                $lote = [];
                while ($registro = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if ($columnas === null) {
                        $columnas = array_keys($registro);
                    }
                    $lote[] = '(' . implode(', ', array_map(static fn($v) => literalSql($pdo, $v), array_values($registro))) . ')';
                    if (count($lote) >= 100) {
                        $cols = implode('`,`', array_map(static fn($c) => str_replace('`', '``', (string)$c), $columnas));
                        fwrite($fh, "INSERT INTO `{$tablaEsc}` (`{$cols}`) VALUES\n" . implode(",\n", $lote) . ";\n");
                        $lote = [];
                    }
                }
                if ($lote !== [] && $columnas !== null) {
                    $cols = implode('`,`', array_map(static fn($c) => str_replace('`', '``', (string)$c), $columnas));
                    fwrite($fh, "INSERT INTO `{$tablaEsc}` (`{$cols}`) VALUES\n" . implode(",\n", $lote) . ";\n");
                }
                fwrite($fh, "\n");
            }
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    } catch (Throwable $e) {
        fclose($fh);
        @unlink($destino);
        throw $e;
    }

    fclose($fh);
    return ['nombre' => $nombre, 'ruta' => $destino, 'tamano' => (int) filesize($destino)];
}

function formatoBytes(int $bytes): string
{
    $unidades = ['B', 'KB', 'MB', 'GB'];
    $valor = max(0, $bytes);
    $i = 0;
    while ($valor >= 1024 && $i < count($unidades) - 1) {
        $valor /= 1024;
        $i++;
    }
    return number_format($valor, $i === 0 ? 0 : 2, '.', ' ') . ' ' . $unidades[$i];
}
