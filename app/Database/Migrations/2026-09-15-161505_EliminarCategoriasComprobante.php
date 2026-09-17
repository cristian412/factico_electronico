<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Elimina la categorización de comprobantes (categorias_comprobante):
 * era la taxonomía de gastos PERSONALES del FACTICO legacy (Alimentos,
 * Belleza, Entretenimiento...) — no encaja con la contabilidad de una
 * persona jurídica. Pedido explícito de Cristian: la imputación pasa a
 * resolver siempre directo contra el plan de cuentas por tipo_registro
 * (compras/ventas/ingresos/egresos), sin la categoría como capa
 * intermedia. La cuenta puntual por balde (cuenta_grav_10_id/etc.,
 * elegida a mano en la carga — "es una mercadería o un bien de uso")
 * sigue siendo la forma real de distinguir compras/ventas dentro de un
 * mismo tipo_registro, tal como ya era antes de esto (ver
 * AsientoGenerador) — categoria_id nunca la reemplazaba, solo era un
 * fallback adicional que en la práctica nunca se llegaba a completar
 * (el campo estaba oculto en la pantalla de carga).
 */
class EliminarCategoriasComprobante extends Migration
{
    public function up()
    {
        // Con categoria_id todavía tenía sentido más de una fila por
        // empresa+tipo_registro (una por categoría puntual, más una
        // default con categoria_id null). Sin ella, solo puede quedar
        // UNA fila por empresa+tipo_registro — nos quedamos con la más
        // vieja (menor id) de cada grupo y descartamos el resto antes
        // de poder borrar la columna. Vía query builder (no SQL crudo
        // con el nombre de tabla pelado) para que respete $db->DBPrefix
        // — la conexión de test corre con prefijo "db_" y una consulta
        // cruda contra el nombre sin prefijo revienta ahí con "no such
        // table".
        $vistos  = [];
        $aBorrar = [];

        foreach ($this->db->table('imputaciones_contables')->orderBy('id')->get()->getResultArray() as $fila) {
            $clave = $fila['empresa_id'] . '|' . $fila['tipo_registro'];

            if (isset($vistos[$clave])) {
                $aBorrar[] = $fila['id'];
            } else {
                $vistos[$clave] = true;
            }
        }

        if ($aBorrar) {
            $this->db->table('imputaciones_contables')->whereIn('id', $aBorrar)->delete();
        }

        $this->soltarForeignKeyDeCategoria('imputaciones_contables');
        $this->forge->dropColumn('imputaciones_contables', 'categoria_id');

        $this->soltarForeignKeyDeCategoria('comprobantes');
        $this->forge->dropColumn('comprobantes', 'categoria_id');

        $this->forge->dropTable('categorias_comprobante', true);
    }

    /**
     * El nombre real de la FK lo genera CodeIgniter, no lo elegimos
     * nosotros — se busca dinámicamente (mismo patrón que
     * RenombrarClientesAEmpresas) en vez de asumir un nombre fijo,
     * porque bajo SQLite (tests) dropColumn() reconstruye la tabla
     * entera y si la FK sigue registrada intenta recrearla apuntando a
     * una columna que ya no va a existir, y revienta con
     * "Field categoria_id not found".
     */
    private function soltarForeignKeyDeCategoria(string $tabla): void
    {
        foreach ($this->db->getForeignKeyData($tabla) as $fk) {
            if (in_array('categoria_id', (array) $fk->column_name, true)) {
                $this->forge->dropForeignKey($tabla, $fk->constraint_name);
            }
        }
    }

    public function down()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'grupo'      => ['type' => 'VARCHAR', 'constraint' => 60],
            'nombre'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('grupo');
        $this->forge->createTable('categorias_comprobante', true);

        $this->forge->addColumn('comprobantes', [
            'categoria_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'tipo_comprobante_id'],
        ]);
        $this->forge->addForeignKey('categoria_id', 'categorias_comprobante', 'id', '', 'SET NULL');
        $this->forge->processIndexes('comprobantes');

        $this->forge->addColumn('imputaciones_contables', [
            'categoria_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'tipo_registro'],
        ]);
        $this->forge->addForeignKey('categoria_id', 'categorias_comprobante', 'id', '', 'CASCADE');
        $this->forge->processIndexes('imputaciones_contables');
    }
}
