<?php

namespace App\Controllers;

use App\Controllers\Crud\CrudController;
use App\Libraries\Integraciones\EkuatiaEmisorClient;
use App\Models\Empresa;
use App\Models\Cobro;
use App\Models\FormaPago;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class CobrosController extends CrudController
{
    protected string $modelClass     = Cobro::class;
    protected string $ruta           = 'cobros';
    protected string $titulo         = 'Cobros';
    protected string $tituloSingular = 'Cobro';

    protected array $columnas = [
        'empresa'    => 'Empresa',
        'monto'      => 'Monto',
        'fecha_pago' => 'Fecha',
        'forma_pago' => 'Forma de pago',
    ];

    /** 'opciones' con closures no puede ser un valor por defecto de propiedad (ver ComprobantesController). */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->campos = [
            'empresa_id' => [
                'label'      => 'Empresa',
                'tipo'       => 'select',
                'requerido'  => true,
                'reglas'     => 'required|is_natural_no_zero',
                'perteneceA' => Empresa::class,
                'opciones'   => static fn () => array_column(
                    model(Empresa::class)->orderBy('razon_social')->findAll(),
                    'razon_social',
                    'id'
                ),
            ],
            'monto' => [
                'label'     => 'Monto (Gs.)',
                'tipo'      => 'number',
                'requerido' => true,
                'reglas'    => 'required|is_natural_no_zero',
            ],
            'fecha_pago' => [
                'label'     => 'Fecha de pago',
                'tipo'      => 'date',
                'requerido' => true,
                'reglas'    => 'required|valid_date',
            ],
            'forma_pago_id' => [
                'label'      => 'Forma de pago',
                'tipo'       => 'select',
                'perteneceA' => FormaPago::class,
                'reglas'     => 'permit_empty|is_natural_no_zero',
                'opciones'   => static fn () => model(FormaPago::class)->paraSelect(),
            ],
        ];
    }

    public function index()
    {
        $modelo = model(Cobro::class)->orderBy('fecha_pago', 'DESC');

        if ($empresaId = $this->request->getGet('empresa_id')) {
            $modelo->where('empresa_id', $empresaId);
        }

        $cobros    = $modelo->findAll();
        $empresas  = array_column(model(Empresa::class)->findAll(), 'razon_social', 'id');
        $formas    = model(FormaPago::class)->paraSelect();

        foreach ($cobros as &$fila) {
            $fila['empresa']    = $empresas[$fila['empresa_id']] ?? '?';
            $fila['forma_pago'] = $formas[$fila['forma_pago_id']] ?? '—';
            $fila['monto']      = number_format((float) $fila['monto'], 0, ',', '.') . ' Gs.';
        }

        return view('cobros/index', [
            'titulo'        => $this->titulo,
            'activeNav'     => 'cobros',
            'empresaActiva' => $empresaId ? model(Empresa::class)->find($empresaId) : null,
            'ruta'          => $this->ruta,
            'columnas'      => $this->columnas,
            'filas'         => $cobros,
        ]);
    }

    public function crear()
    {
        if (! $this->validate($this->reglas()) || ! $this->validarPertenencias()) {
            return redirect()->to(site_url($this->ruta . '/nuevo'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $datos               = $this->datosDelFormulario(false);
        $datos['usuario_id'] = session()->get('usuario_id');

        $this->modelo()->insert($datos);

        return redirect()->to(site_url($this->ruta))->with('success', 'Cobro guardado.');
    }

    /**
     * Emite la Factura Electrónica de este cobro vía el servicio externo
     * ekuatia-emisor (login + formulario + firma remota en la DNIT). No es
     * instantáneo — el navegador real del otro lado tarda varios segundos.
     */
    public function emitirFactura($id)
    {
        $volverA = site_url($this->ruta) . ($this->request->getPost('empresa_id') ? '?empresa_id=' . $this->request->getPost('empresa_id') : '');

        $cobro = $this->modelo()->find($id);
        if (! $cobro) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (! empty($cobro['factura_emitida_en'])) {
            return $this->respuestaEmision($volverA, false, 'Este cobro ya tiene una factura emitida (CDC ' . $cobro['cdc'] . ').', $cobro['cdc']);
        }

        $empresa = model(Empresa::class)->find($cobro['empresa_id']);
        if (! $empresa || empty($empresa['ruc']) || empty($empresa['dv']) || empty($empresa['razon_social'])) {
            return $this->respuestaEmision($volverA, false, 'La empresa de este cobro no tiene RUC, dígito verificador o razón social cargados.');
        }

        $resultado = (new EkuatiaEmisorClient())->emitirFactura([
            'ruc'         => $empresa['ruc'],
            'dv'          => $empresa['dv'],
            'razonSocial' => $empresa['razon_social'],
            'descripcion' => 'Servicios de contabilidad - ' . $this->nombrePeriodo($cobro['fecha_pago']),
            'monto'       => (int) $cobro['monto'],
        ]);

        // emitirFactura() puede tardar varios minutos (login con reintentos +
        // firma remota): confirmado en vivo que en ese lapso MySQL cierra la
        // conexión por inactividad ("MySQL server has gone away") y el
        // guardado de abajo fallaba. reconnect() la vuelve a abrir si hace
        // falta.
        db_connect()->reconnect();

        if ($resultado['ok'] ?? false) {
            $this->modelo()->update($id, [
                'cdc'                => $resultado['cdc'] ?? null,
                'factura_emitida_en' => date('Y-m-d H:i:s'),
                'factura_error'      => null,
            ]);
            $cobro = $this->modelo()->find($id); // releer: trae factura_hash (ya existía desde el insert)

            $email     = $this->enviarFacturaPorEmail($empresa, $resultado);
            $whatsapp  = $this->guardarPdfYArmarWhatsapp($cobro, $empresa, $resultado);

            return $this->respuestaEmision(
                $volverA,
                true,
                'Factura electrónica emitida. CDC: ' . ($resultado['cdc'] ?? '?'),
                $resultado['cdc'] ?? null,
                $email,
                $whatsapp
            );
        }

        $this->modelo()->update($id, ['factura_error' => $resultado['error'] ?? 'Error desconocido']);

        return $this->respuestaEmision($volverA, false, 'No se pudo emitir la factura: ' . ($resultado['error'] ?? 'error desconocido'));
    }

    /**
     * El botón "Emitir factura" llama a esto por fetch (no un submit normal)
     * para poder mostrar el resultado DENTRO del modal de progreso antes de
     * recargar la lista. Si por algún motivo llega sin ese header (JS
     * deshabilitado), cae al redirect+flash de siempre.
     *
     * @param array{intentado:bool, ok?:bool, destinatario?:string, motivo?:string}|null $email
     * @param array{link:string, texto:string}|null $whatsapp
     */
    private function respuestaEmision(string $volverA, bool $ok, string $mensaje, ?string $cdc = null, ?array $email = null, ?array $whatsapp = null)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'        => $ok,
                'mensaje'   => $mensaje,
                'cdc'       => $cdc,
                'volverA'   => $volverA,
                'email'     => $email,
                'whatsapp'  => $whatsapp,
            ]);
        }

        $redirect = redirect()->to($volverA);

        return $ok ? $redirect->with('success', $mensaje) : $redirect->with('errors', ['factura' => $mensaje]);
    }

    /**
     * Manda el PDF (KuDE) de la factura recién emitida al correo de la
     * empresa, si tiene uno cargado. Best-effort a propósito: la factura ya
     * quedó aprobada en la DNIT pase lo que pase acá, así que un fallo de
     * email nunca debe verse como si la emisión hubiera fallado.
     *
     * @param array{ok:bool, cdc?:string, mensaje?:string, kude_pdf_base64?:?string} $resultado
     * @return array{intentado:bool, ok?:bool, destinatario?:string, motivo?:string}
     */
    private function enviarFacturaPorEmail(array $empresa, array $resultado): array
    {
        if (empty($empresa['correo'])) {
            return ['intentado' => false, 'motivo' => 'La empresa no tiene un correo de contacto cargado.'];
        }

        $email = \Config\Services::email();
        $email->setFrom(env('email.fromEmail', 'noreply@factico.com.py'), env('email.fromName', 'FACTICO'));
        $email->setTo($empresa['correo']);
        $email->setSubject('Factura electrónica - ' . $empresa['razon_social']);
        $email->setMessage(
            "Hola,\n\n" .
            "Te adjuntamos la Factura Electrónica correspondiente a los servicios de contabilidad.\n\n" .
            'CDC: ' . ($resultado['cdc'] ?? '-') . "\n" .
            "Podés verificar su validez en: https://ekuatia.set.gov.py/consultas/\n\n" .
            'Saludos,' . "\n" . 'FACTICO'
        );

        $pdfBase64 = $resultado['kude_pdf_base64'] ?? null;
        if ($pdfBase64) {
            $pdf = base64_decode($pdfBase64, true);
            if ($pdf !== false) {
                $email->attach($pdf, 'attachment', 'Factura-' . ($resultado['cdc'] ?? 'electronica') . '.pdf', 'application/pdf');
            }
        }

        $enviado = $email->send();

        if (! $enviado) {
            log_message('error', 'No se pudo enviar la factura por email a {to}: {debug}', [
                'to'    => $empresa['correo'],
                'debug' => $email->printDebugger(['headers']),
            ]);
        }

        return ['intentado' => true, 'ok' => $enviado, 'destinatario' => $empresa['correo']];
    }

    /**
     * Guarda el PDF (KuDE) en disco -- mismo lugar/patrón que
     * DocumentosController::guardarArchivo() -- y arma el link público +
     * el texto listo para pegar en WhatsApp. Si no vino el PDF (el KuDE es
     * best-effort del lado del microservicio), no hay nada que compartir:
     * la factura sigue quedando emitida igual, simplemente no se ofrece
     * este botón.
     *
     * @param array{ok:bool, cdc?:string, kude_pdf_base64?:?string} $resultado
     * @return array{link:string, texto:string}|null
     */
    private function guardarPdfYArmarWhatsapp(array $cobro, array $empresa, array $resultado): ?array
    {
        $pdfBase64 = $resultado['kude_pdf_base64'] ?? null;
        if (! $pdfBase64) {
            return null;
        }

        $pdf = base64_decode($pdfBase64, true);
        if ($pdf === false) {
            return null;
        }

        $carpeta = WRITEPATH . 'uploads/facturas/' . $cobro['contador_id'];
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        file_put_contents($carpeta . '/' . $cobro['id'] . '.pdf', $pdf);

        $link  = site_url('cobros/compartido/' . $cobro['factura_hash']);
        $texto = 'Hola! Te comparto la factura electrónica de ' . $empresa['razon_social']
            . ' (CDC: ' . ($resultado['cdc'] ?? '-') . '):' . "\n" . $link;

        return ['link' => $link, 'texto' => $texto];
    }

    /**
     * Mismo PDF que se adjuntó por email, pero por una ruta pública (sin
     * 'auth' -- ver Routes.php) y buscando por hash en vez de id: es el
     * link que se comparte por WhatsApp. Sin TenantContext activo (nadie
     * inició sesión), TenantModel::builder() no filtra por contador_id --
     * está bien: el hash de 128 bits ya es la única credencial que hace
     * falta acá. Mismo patrón que DocumentosController::compartido().
     */
    public function compartida($hash)
    {
        $cobro = model(Cobro::class)->where('factura_hash', $hash)->first();

        if (! $cobro || empty($cobro['factura_emitida_en'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $ruta = WRITEPATH . 'uploads/facturas/' . $cobro['contador_id'] . '/' . $cobro['id'] . '.pdf';

        if (! is_file($ruta)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->servirArchivoCacheado($ruta, 'application/pdf', 'Factura-' . $cobro['cdc'] . '.pdf');
    }

    /**
     * Paso actual de la emisión en curso (si hay una), consultado por JS
     * mientras el usuario espera en la ventana de progreso.
     */
    public function estadoEmision()
    {
        return $this->response->setJSON((new EkuatiaEmisorClient())->consultarEstado());
    }

    private function nombrePeriodo(string $fechaPago): string
    {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $fecha = new \DateTime($fechaPago);

        return $meses[(int) $fecha->format('n') - 1] . ' ' . $fecha->format('Y');
    }
}
