<?php

require_once __DIR__ . '/Conexion.php';

class Backup extends Conexion
{
    /** Cuántas copias se guardan. */
    public const CONSERVAR = 14;

    /** Carpeta fuera de public_html (en local: al lado del proyecto). */
    public static function carpeta(): string
    {
        $dir = dirname(__DIR__, 3) . '/backups_tienda';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
            @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
        }
        return $dir;
    }

    /** ¿Hay una copia de hoy? */
    public function hayDeHoy(): bool
    {
        return (bool) glob(self::carpeta() . '/backup_' . date('Y-m-d') . '_*.sql.gz');
    }

    /** Hace una copia completa de la base. Devuelve el nombre del archivo o null si falló. */
    public function crear(): ?string
    {
        @set_time_limit(300);

        $nombre = 'backup_' . date('Y-m-d_H-i-s') . '.sql.gz';
        $ruta   = self::carpeta() . '/' . $nombre;
        $gz     = @gzopen($ruta, 'wb6');
        if (!$gz) {
            error_log('Backup: no se pudo crear ' . $ruta);
            return null;
        }

        try {
            gzwrite($gz, "-- Copia de seguridad · " . date('d/m/Y H:i') . "\n");
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tablas = $this->db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetch_all(MYSQLI_NUM);

            foreach ($tablas as [$tabla]) {
                $t = '`' . str_replace('`', '``', $tabla) . '`';

                $crear = $this->db->query("SHOW CREATE TABLE $t")->fetch_row()[1];
                gzwrite($gz, "DROP TABLE IF EXISTS $t;\n$crear;\n\n");

                // Los datos, de a tandas para no llenar la memoria
                $res = $this->db->query("SELECT * FROM $t", MYSQLI_USE_RESULT);
                $tanda = [];
                while ($fila = $res->fetch_row()) {
                    $valores = array_map(
                        fn($v) => $v === null ? 'NULL' : "'" . $this->db->real_escape_string($v) . "'",
                        $fila
                    );
                    $tanda[] = '(' . implode(',', $valores) . ')';

                    if (count($tanda) >= 200) {
                        gzwrite($gz, "INSERT INTO $t VALUES\n" . implode(",\n", $tanda) . ";\n");
                        $tanda = [];
                    }
                }
                $res->free();
                if ($tanda) {
                    gzwrite($gz, "INSERT INTO $t VALUES\n" . implode(",\n", $tanda) . ";\n");
                }
                gzwrite($gz, "\n");
            }

            gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n");
            gzclose($gz);

        } catch (Throwable $e) {
            gzclose($gz);
            @unlink($ruta);
            error_log('Backup: ' . $e->getMessage());
            return null;
        }

        $this->limpiar();
        return $nombre;
    }

    /** Lista de copias, la más nueva primero. */
    public function listar(): array
    {
        $archivos = glob(self::carpeta() . '/backup_*.sql.gz') ?: [];
        rsort($archivos);

        return array_map(fn($f) => [
            'nombre' => basename($f),
            'fecha'  => filemtime($f),
            'peso'   => filesize($f),
        ], $archivos);
    }

    /** Ruta de una copia, solo si el nombre es válido (evita que pidan otros archivos). */
    public function ruta(string $nombre): ?string
    {
        if (!preg_match('/^backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.sql\.gz$/', $nombre)) {
            return null;
        }
        $ruta = self::carpeta() . '/' . $nombre;
        return is_file($ruta) ? $ruta : null;
    }

    /** Deja solo las últimas CONSERVAR. */
    private function limpiar(): void
    {
        $archivos = glob(self::carpeta() . '/backup_*.sql.gz') ?: [];
        rsort($archivos);
        foreach (array_slice($archivos, self::CONSERVAR) as $viejo) {
            @unlink($viejo);
        }
    }
}