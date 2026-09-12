<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * "Cliente" en FACTICO significaba el contribuyente al que el estudio
 * le lleva la contabilidad — pero en el mapa de módulos (Starsoft)
 * "Clientes"/"Proveedores" significa otra cosa: los terceros con los
 * que ESA empresa comercia. Para no compartir el mismo nombre entre
 * dos conceptos distintos, se libera "Cliente" renombrando el
 * contribuyente a Empresa en toda la base.
 *
 * Todo por Forge (renameTable()/modifyColumn() con 'name'), no SQL
 * crudo — así corre igual en MySQL (real) y SQLite (tests), que no
 * soporta ni RENAME TABLE ni CHANGE COLUMN con la sintaxis de MySQL.
 *
 * Un matiz de SQLite: para renombrar una columna, CodeIgniter reconstruye
 * la tabla entera (CREATE + COPY + DROP) porque SQLite no tiene
 * ALTER COLUMN. Al reconstruirla, `CodeIgniter\Database\SQLite3\Table`
 * intenta reponer la FK de `cliente_id` pero ya no encuentra esa columna
 * (se llama `empresa_id` en la tabla nueva) y explota con "Field
 * cliente_id not found". En MySQL real esto no pasa: `CHANGE COLUMN`
 * migra la FK sola. Por eso en SQLite hay que soltar la FK antes de
 * renombrar (no se puede volver a crear después — SQLite tampoco soporta
 * agregar una FK a una tabla existente fuera de CREATE TABLE); en MySQL
 * no se toca nada y la FK sigue intacta como siempre.
 *
 * Segundo matiz, más sutil: reconstruir una tabla en SQLite implica
 * renombrarla a "temp_X" y luego borrar ese "temp_X" — y SQLite
 * actualiza SOLO las FK de OTRAS tablas para que apunten a "temp_X"
 * (nunca las redirige de vuelta a la tabla nueva). Eso deja a cualquier
 * tabla que le apunte por FK (p.ej. imputaciones_contables/
 * configuracion_contable/asiento_detalles → cuentas_contables,
 * o asiento_detalles → asientos) con una referencia rota a una tabla
 * que ya no existe. Por eso también hay que soltar, antes de reconstruir
 * una tabla, toda FK ajena que apunte a ella.
 */
class RenombrarClientesAEmpresas extends Migration
{
    /** tabla => si la columna es NOT NULL (todas lo son salvo bot_sesiones) */
    private array $tablas = [
        'comprobantes'           => true,
        'documentos'             => true,
        'cobros'                 => true,
        'cuentas_contables'      => true,
        'configuracion_contable' => true,
        'imputaciones_contables' => true,
        'asientos'               => true,
        'bot_sesiones'           => false,
    ];

    public function up()
    {
        $this->forge->renameTable('clientes', 'empresas');

        foreach ($this->tablas as $tabla => $requerido) {
            $this->soltarForeignKeysAjenasQueApuntanA($tabla);
            $this->soltarForeignKeySqliteSiHace($tabla, 'cliente_id');

            $this->forge->modifyColumn($tabla, [
                'cliente_id' => [
                    'name'       => 'empresa_id',
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => ! $requerido,
                ],
            ]);
        }
    }

    public function down()
    {
        foreach ($this->tablas as $tabla => $requerido) {
            $this->soltarForeignKeysAjenasQueApuntanA($tabla);
            $this->soltarForeignKeySqliteSiHace($tabla, 'empresa_id');

            $this->forge->modifyColumn($tabla, [
                'empresa_id' => [
                    'name'       => 'cliente_id',
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => ! $requerido,
                ],
            ]);
        }

        $this->forge->renameTable('empresas', 'clientes');
    }

    /**
     * Solo aplica en SQLite (ver docblock de la clase). Busca la FK real
     * de esa columna (el nombre lo genera CodeIgniter, no lo elegimos
     * nosotros) y la suelta antes de que modifyColumn() reconstruya la
     * tabla, para no pisar el bug de Table::createTable().
     */
    private function soltarForeignKeySqliteSiHace(string $tabla, string $columna): void
    {
        if ($this->db->DBDriver !== 'SQLite3') {
            return;
        }

        foreach ($this->db->getForeignKeyData($tabla) as $fk) {
            if (in_array($columna, (array) $fk->column_name, true)) {
                $this->forge->dropForeignKey($tabla, $fk->constraint_name);
            }
        }
    }

    /**
     * Segundo matiz de SQLite (ver docblock de la clase): antes de
     * reconstruir $tabla hay que soltar toda FK de CUALQUIER OTRA tabla
     * que apunte a esta, o quedan apuntando a la "temp_X" que se borra
     * al final de la reconstrucción.
     */
    private function soltarForeignKeysAjenasQueApuntanA(string $tabla): void
    {
        if ($this->db->DBDriver !== 'SQLite3') {
            return;
        }

        $prefijo = $this->db->DBPrefix;

        foreach ($this->db->listTables() as $otraTablaConPrefijo) {
            $otraTabla = str_starts_with($otraTablaConPrefijo, $prefijo)
                ? substr($otraTablaConPrefijo, strlen($prefijo))
                : $otraTablaConPrefijo;

            if ($otraTabla === $tabla) {
                continue;
            }

            foreach ($this->db->getForeignKeyData($otraTabla) as $fk) {
                if ($fk->foreign_table_name === $tabla || $fk->foreign_table_name === $prefijo . $tabla) {
                    $this->forge->dropForeignKey($otraTabla, $fk->constraint_name);
                }
            }
        }
    }
}
