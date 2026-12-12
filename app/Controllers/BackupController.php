<?php

class BackupController extends Controller
{
    public function index()
    {
        $msg = $_SESSION['backup_msg'] ?? null;
        unset($_SESSION['backup_msg']);

        $this->view('admin/backups/index', [
            'copias' => (new Backup())->listar(),
            'msg'    => $msg,
        ]);
    }

    /** "Hacer copia ahora" */
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/backups');
        }

        $nombre = (new Backup())->crear();
        $_SESSION['backup_msg'] = $nombre
            ? ['ok', 'Copia hecha: ' . $nombre]
            : ['error', 'No se pudo hacer la copia. Revisá el registro de errores.'];

        $this->redirect(BASE_URL . '/admin/backups');
    }

    /** Descarga una copia. */
    public function descargar()
    {
        $ruta = (new Backup())->ruta((string) ($_GET['f'] ?? ''));
        if (!$ruta) {
            $this->redirect(BASE_URL . '/admin/backups');
        }

        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($ruta) . '"');
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;
    }
}