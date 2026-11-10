<?php

namespace App\Models;

use Config\Services;

class PreinscripcionRuc extends TenantModel
{
    protected $table            = 'preinscripciones_ruc';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $deletedField     = 'deleted_at';
    protected $allowedFields    = [
        'contador_id',
        'contribuyente_id',
        'estado',
        'tipo_inscripcion',
        'tipo_documento',
        'numero_documento',
        'nombres',
        'apellidos',
        'correo_principal',
        'datos_json',
        'cedula_archivo',
        'selfie_archivo',
        'observacion',
        'clave_marangatu_cifrada',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** Los 7 pasos del trámite, en orden — lo que ve el contribuyente en su panel. */
    public const ESTADOS_EN_ORDEN = [
        'iniciado'              => 'Iniciado',
        'analizado_contador'    => 'Analizado por el contador',
        'presentado_dnit'       => 'Presentado en DNIT',
        'en_analisis_dnit'      => 'En análisis por DNIT',
        'aprobado_dnit'         => 'Aprobado por DNIT',
        'presentacion_personal' => 'Presentación en persona en DNIT',
        'finalizado'            => 'Finalizado',
    ];

    /** Fuera de la secuencia lineal: puede pasar en cualquier punto del trámite. */
    public const ESTADO_EXCEPCION = 'rechazado';

    public const ESTADOS = self::ESTADOS_EN_ORDEN + ['rechazado' => 'Rechazado'];

    /**
     * Guarda la contraseña de Marangatú del contribuyente cifrada con el
     * servicio Encryption de CI4 (encryption.key en .env) — nunca en claro.
     * Separado de un simple `update()` para que sea obvio en los call sites
     * que esto maneja un secreto, no un campo más.
     */
    public function guardarClaveMarangatu(int $id, string $claveEnClaro): void
    {
        $cifrada = base64_encode(Services::encrypter()->encrypt($claveEnClaro));
        $this->update($id, ['clave_marangatu_cifrada' => $cifrada]);
    }

    /** Solo para que el contador la vea/use manualmente — nunca se auto-envía a ningún lado. */
    public function verClaveMarangatu(array $fila): ?string
    {
        if (empty($fila['clave_marangatu_cifrada'])) {
            return null;
        }

        return Services::encrypter()->decrypt(base64_decode($fila['clave_marangatu_cifrada']));
    }
}
