<?php

namespace App\Models;

use CodeIgniter\Model;

/** No es TenantModel: siempre se accede a través de un Asiento ya scopeado. */
class AsientoDetalle extends Model
{
    protected $table         = 'asiento_detalles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['asiento_id', 'cuenta_id', 'debe', 'haber', 'concepto'];
    protected $useTimestamps = false;
}
