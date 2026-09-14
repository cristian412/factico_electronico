<?php

namespace App\Models;

class EmpresaTimbrado extends TenantModel
{
    protected $table            = 'empresa_timbrados';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'contador_id',
        'empresa_id',
        'tipo_comprobante_id',
        'timbrado',
        'establecimiento',
        'punto_expedicion',
        'numero_desde',
        'numero_hasta',
        'proximo_numero',
        'fecha_inicio_vigencia',
        'fecha_fin_vigencia',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['setTenantOnInsert', 'proximoNumeroPorDefecto'];

    public function paraEmpresa(int $empresaId): array
    {
        return $this->where('empresa_id', $empresaId)->orderBy('id')->findAll();
    }

    /** Si no se especifica, el próximo número arranca en numero_desde. */
    protected function proximoNumeroPorDefecto(array $row): array
    {
        if (empty($row['data']['proximo_numero']) && ! empty($row['data']['numero_desde'])) {
            $row['data']['proximo_numero'] = $row['data']['numero_desde'];
        }

        return $row;
    }

    /**
     * El timbrado activo de esta empresa para ese tipo de comprobante:
     * vigente por fecha y con números todavía disponibles. Si hay más
     * de uno vigente (no debería pasar por el índice único, pero por
     * las dudas) toma el de vencimiento más próximo.
     */
    public function activoParaEmpresa(int $empresaId, int $tipoComprobanteId): ?array
    {
        $hoy = date('Y-m-d');

        return $this->where('empresa_id', $empresaId)
            ->where('tipo_comprobante_id', $tipoComprobanteId)
            ->where('proximo_numero <=', 'numero_hasta', false)
            ->groupStart()
                ->where('fecha_inicio_vigencia IS NULL')
                ->orGroupStart()->where('fecha_inicio_vigencia <=', $hoy)->groupEnd()
            ->groupEnd()
            ->groupStart()
                ->where('fecha_fin_vigencia IS NULL')
                ->orGroupStart()->where('fecha_fin_vigencia >=', $hoy)->groupEnd()
            ->groupEnd()
            ->orderBy('fecha_fin_vigencia', 'ASC')
            ->first();
    }

    /** "001-001-0001234" — el formato paraguayo de siempre. */
    public function formatearNumero(array $timbrado, int $numero): string
    {
        return sprintf('%s-%s-%07d', $timbrado['establecimiento'], $timbrado['punto_expedicion'], $numero);
    }

    /**
     * Consume el próximo número (lo incrementa) y devuelve el
     * comprobante ya formateado para usar. No hay lock explícito —
     * para el patrón de uso real (un contador tipeando de a un
     * comprobante genuinamente a la vez, no un equipo cargando en
     * paralelo) alcanza; si eso cambia, esto necesita una transacción
     * con SELECT ... FOR UPDATE.
     */
    public function consumirSiguiente(int $timbradoId): ?string
    {
        $timbrado = $this->find($timbradoId);

        if (! $timbrado) {
            return null;
        }

        $numero = (int) $timbrado['proximo_numero'];

        $this->skipValidation(true)->update($timbradoId, ['proximo_numero' => $numero + 1]);

        return $this->formatearNumero($timbrado, $numero);
    }
}
