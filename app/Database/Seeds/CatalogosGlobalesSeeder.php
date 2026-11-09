<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Catálogos globales (no tenant-scoped) que las migraciones de sus
 * respectivas tablas crean vacíos — ver CreateTiposComprobante,
 * CreateFormasPago, CreateTiposDocumento. Sin este seeder, la carga de
 * comprobantes falla en cualquier instalación nueva con "No se encontró
 * el tipo de comprobante X en el catálogo" apenas se sube el primer PDF
 * (así quedó vacía la base de producción hasta el 2026-09-21).
 */
class CatalogosGlobalesSeeder extends Seeder
{
    public function run()
    {
        $this->upsertPorNombre('tipos_comprobante', [
            'AUTOFACTURA',
            'BOLETA DE TRANSPORTE PÚBLICO DE PASAJEROS',
            'BOLETA DE VENTA',
            'BOLETA RESIMPLE',
            'BOLETOS DE LOTERÍAS, JUEGOS DE AZAR',
            'BOLETO O TICKET DE TRANSPORTE AÉREO',
            'DESPACHO DE IMPORTACIÓN',
            'ENTRADA A ESPECTÁCULOS PÚBLICOS',
            'FACTURA',
            'NOTA DE CRÉDITO',
            'NOTA DE DÉBITO',
            'TICKET MÁQUINA REGISTRADORA',
            'COMPROBANTE DE EGRESOS POR COMPRAS A CRÉDITO',
            'COMPROBANTE DEL EXTERIOR LEGALIZADO',
            'COMPROBANTE DE INGRESO POR VENTAS A CRÉDITO',
        ]);

        $this->upsertPorNombre('formas_pago', [
            'Efectivo',
            'Transferencia bancaria',
            'Giro Tigo Money',
            'Tarjeta de crédito',
            'Tarjeta de débito',
            'Cheque',
        ]);

        $this->upsertPorNombre('tipos_documento', [
            'Sin definir',
            'Declaración Jurada',
            'Declaración Jurada Rectificativa',
            'CCT',
            'Constancia Declaración RG 90',
            'Constancia de Actualización de Datos',
            'Recibo de pago de Impuestos o Multas',
            'Comunicación de Numeración utilizada y baja de documentos',
        ]);
    }

    /** @param list<string> $nombres */
    private function upsertPorNombre(string $tabla, array $nombres): void
    {
        foreach ($nombres as $nombre) {
            $existe = $this->db->table($tabla)->where('nombre', $nombre)->get()->getRow();

            if ($existe) {
                continue;
            }

            $this->db->table($tabla)->insert([
                'nombre'     => $nombre,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
