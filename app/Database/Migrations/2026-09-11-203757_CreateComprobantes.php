<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Comprobantes fiscales de un cliente. Colapsa los catálogos SI/NO del
 * esquema legacy (com_imp_iva, com_imp_ire, com_imp_irp, com_mon_extr,
 * com_no_imputa — cinco tablas de dos filas cada una) en columnas
 * booleanas directas; cod_tipo_registros/cod_condicion_venta/
 * cod_tipoidentificador/com_medio_generacion/com_estado (todos de
 * pocos valores fijos) pasan a ENUM. tipos_comprobante, formas_pago y
 * categorias_comprobante siguen siendo catálogos reales porque son
 * listas largas y potencialmente editables.
 */
class CreateComprobantes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'contador_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'cliente_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'tipo_comprobante_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'categoria_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'forma_pago_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'tipo_registro' => [
                'type'       => 'ENUM',
                'constraint' => ['ventas', 'compras', 'ingresos', 'egresos'],
            ],
            'identificador_tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['ruc', 'cedula'],
                'default'    => 'ruc',
            ],
            'identificador' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'comment'    => 'RUC o CI de la contraparte (proveedor si es compra, cliente si es venta)',
            ],
            'razon_social' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'comment'    => 'Nombre de la contraparte',
            ],
            'condicion_venta' => [
                'type'       => 'ENUM',
                'constraint' => ['contado', 'credito'],
                'default'    => 'contado',
            ],
            'medio_generacion' => [
                'type'       => 'ENUM',
                'constraint' => ['autoimpresor', 'preimpreso', 'virtual', 'electronico'],
                'default'    => 'preimpreso',
            ],
            'fecha_emision' => ['type' => 'DATE'],
            'periodo' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
                'comment'    => 'AAAA-MM',
            ],
            'timbrado' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'numero_comprobante' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'comment'    => 'ej. 001-001-0001234',
            ],
            'gravado_10' => ['type' => 'INT', 'constraint' => 14, 'default' => 0],
            'gravado_5'  => ['type' => 'INT', 'constraint' => 14, 'default' => 0],
            'exento'     => ['type' => 'INT', 'constraint' => 14, 'default' => 0],
            'total'      => ['type' => 'INT', 'constraint' => 14, 'default' => 0],
            'afecta_iva' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'afecta_ire' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'afecta_irp' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'moneda_extranjera' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'no_imputa'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'estado' => [
                'type'       => 'ENUM',
                'constraint' => ['cargado', 'ilegible', 'ruc_incorrecto', 'incompleto', 'duplicado', 'otro_periodo'],
                'default'    => 'cargado',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('contador_id', 'contadores', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('tipo_comprobante_id', 'tipos_comprobante', 'id', '', 'RESTRICT');
        $this->forge->addForeignKey('categoria_id', 'categorias_comprobante', 'id', '', 'SET NULL');
        $this->forge->addForeignKey('forma_pago_id', 'formas_pago', 'id', '', 'SET NULL');
        $this->forge->addKey('periodo');
        $this->forge->addKey('tipo_registro');
        $this->forge->createTable('comprobantes', true);
    }

    public function down()
    {
        $this->forge->dropTable('comprobantes', true);
    }
}
