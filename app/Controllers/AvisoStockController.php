<?php

class AvisoStockController extends Controller
{
    /** Tienda (AJAX): el cliente deja su WhatsApp para que le avisen. */
    public function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false], 405);
        }

        // Freno simple contra abuso: hasta 10 avisos por sesión
        $_SESSION['avisos_creados'] = ($_SESSION['avisos_creados'] ?? 0) + 1;
        if ($_SESSION['avisos_creados'] > 10) {
            $this->json(['ok' => false, 'mensaje' => 'Ya anotamos varios avisos. Si necesitás algo más, escribinos por WhatsApp.']);
        }

        $error = (new AvisoStock())->crear(
            (int) ($_POST['id_variante'] ?? 0),
            (string) ($_POST['telefono'] ?? ''),
            $_POST['nombre'] ?? null
        );

        $this->json($error ? ['ok' => false, 'mensaje' => $error] : ['ok' => true]);
    }

    /** Admin: la pantalla de avisos. */
    public function index()
    {
        $msg = $_SESSION['avisos_msg'] ?? null;
        unset($_SESSION['avisos_msg']);

        $this->view('admin/avisos/index', [
            'grupos' => (new AvisoStock())->pendientesAgrupados(),
            'msg'    => $msg,
        ]);
    }

    /** Admin: marcar como avisado (también por AJAX, desde el botón de WhatsApp) o quitar. */
    public function marcar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/avisos');
        }

        $accion = ($_POST['accion'] ?? '') === 'quitar' ? 'quitar' : 'avisado';
        $n = (new AvisoStock())->marcar((array) ($_POST['ids'] ?? []), $accion);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            $this->json(['ok' => true, 'n' => $n]);
        }

        $_SESSION['avisos_msg'] = ['ok', $accion === 'quitar' ? 'Quitado de la lista.' : 'Marcado como avisado.'];
        $this->redirect(BASE_URL . '/admin/avisos');
    }
}