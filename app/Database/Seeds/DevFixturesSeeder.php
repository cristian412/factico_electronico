<?php

namespace App\Database\Seeds;

use App\Models\Comprobante;
use App\Models\Contador;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\Usuario;
use CodeIgniter\Database\Seeder;

/**
 * Datos de prueba para desarrollo local: un estudio y su usuario dueño,
 * para tener un login funcionando mientras no existe todavía una pantalla
 * de alta de contadores. Nunca corre fuera de `development`.
 */
class DevFixturesSeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT !== 'development') {
            echo "Saltado: solo corre en development.\n";

            return;
        }

        $planes = model(Plan::class);
        $pro    = $planes->where('slug', 'pro')->first();

        if (! $pro) {
            echo "Falta el plan 'pro' — corré primero PlanesSeeder.\n";

            return;
        }

        $contadores = model(Contador::class);
        $contador   = $contadores->where('email_contacto', 'demo@factico.test')->first();

        if (! $contador) {
            $id = $contadores->insert([
                'razon_social'   => 'Estudio Demo',
                'email_contacto' => 'demo@factico.test',
                'plan_id'        => $pro['id'],
                'estado'         => 'activo',
            ]);
            $contador = $contadores->find($id);
            echo "Contador creado: #{$contador['id']} {$contador['razon_social']}\n";
        }

        $usuarios = model(Usuario::class);
        $usuario  = $usuarios->where('email', 'demo@factico.test')->first();

        if (! $usuario) {
            $usuarios->insert([
                'contador_id' => $contador['id'],
                'nombre'      => 'Cristian (demo)',
                'email'       => 'demo@factico.test',
                'password'    => 'factico-dev-2026',
                'rol'         => 'owner',
            ]);
            echo "Usuario creado: demo@factico.test / factico-dev-2026\n";
        } else {
            echo "Ya existía demo@factico.test, no se tocó.\n";
        }

        $this->empresasYComprobantesDePrueba((int) $contador['id']);
    }

    /**
     * Empresas + comprobantes variados para tener algo para clickear en
     * la pantalla de carga sin depender de que Cristian cargue todo a
     * mano. Idempotente: si ya existe la primera empresa de prueba, no
     * duplica nada (se puede correr `spark db:seed DevFixturesSeeder`
     * las veces que haga falta).
     */
    private function empresasYComprobantesDePrueba(int $contadorId): void
    {
        $empresas = model(Empresa::class);

        if ($empresas->where('contador_id', $contadorId)->where('razon_social', 'Ferretería El Tornillo SRL')->first()) {
            echo "Ya existían las empresas/comprobantes de prueba, no se tocó.\n";

            return;
        }

        $datosEmpresas = [
            ['razon_social' => 'Ferretería El Tornillo SRL', 'ruc' => '80234567', 'dv' => '8', 'estado' => 'activo'],
            ['razon_social' => 'Distribuidora Guaraní SA', 'ruc' => '80345678', 'dv' => '9', 'estado' => 'activo'],
        ];

        $idEmpresas = [];
        foreach ($datosEmpresas as $datos) {
            $datos['contador_id'] = $contadorId;
            $idEmpresas[]         = $empresas->insert($datos, true);
            echo "Empresa creada: {$datos['razon_social']}\n";
        }

        // también la que ya existía de antes (Panificadora San Jose), si está
        $panificadora = $empresas->where('contador_id', $contadorId)->where('razon_social LIKE', 'Panificadora San Jose%')->first();
        if ($panificadora) {
            $idEmpresas[] = $panificadora['id'];
        }

        [$ferreteria, $distribuidora] = $idEmpresas;

        $comprobantes = model(Comprobante::class);
        $hoy          = date('Y-m');

        $filas = [
            // compras
            ['empresa_id' => $ferreteria, 'tipo_registro' => 'compras', 'tipo_comprobante_id' => 9, 'categoria_id' => 1, 'identificador_tipo' => 'ruc', 'identificador' => '80099999-1', 'razon_social' => 'ESSAP - Agua Corriente', 'fecha_emision' => "{$hoy}-03", 'timbrado' => '18325371', 'numero_comprobante' => '001-001-0009101', 'condicion_venta' => 'contado', 'medio_generacion' => 'preimpreso', 'forma_pago_id' => 1, 'gravado_10' => 45000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            ['empresa_id' => $ferreteria, 'tipo_registro' => 'compras', 'tipo_comprobante_id' => 9, 'categoria_id' => 2, 'identificador_tipo' => 'ruc', 'identificador' => '80088888-2', 'razon_social' => 'ANDE', 'fecha_emision' => "{$hoy}-05", 'timbrado' => '18325372', 'numero_comprobante' => '001-001-0009102', 'condicion_venta' => 'contado', 'medio_generacion' => 'preimpreso', 'forma_pago_id' => 1, 'gravado_10' => 320000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            ['empresa_id' => $ferreteria, 'tipo_registro' => 'compras', 'tipo_comprobante_id' => 9, 'categoria_id' => 9, 'identificador_tipo' => 'ruc', 'identificador' => '80077777-3', 'razon_social' => 'Inmobiliaria Sur SA', 'fecha_emision' => "{$hoy}-01", 'timbrado' => '18325373', 'numero_comprobante' => '001-001-0009103', 'condicion_venta' => 'credito', 'medio_generacion' => 'autoimpresor', 'forma_pago_id' => 2, 'gravado_10' => 1500000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            // ventas
            ['empresa_id' => $ferreteria, 'tipo_registro' => 'ventas', 'tipo_comprobante_id' => 9, 'identificador_tipo' => 'ruc', 'identificador' => '80456789-1', 'razon_social' => 'Construcciones Paraguay SRL', 'fecha_emision' => "{$hoy}-07", 'timbrado' => '18399001', 'numero_comprobante' => '001-001-0000501', 'condicion_venta' => 'contado', 'medio_generacion' => 'electronico', 'forma_pago_id' => 2, 'gravado_10' => 2200000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            ['empresa_id' => $ferreteria, 'tipo_registro' => 'ventas', 'tipo_comprobante_id' => 3, 'identificador_tipo' => 'cedula', 'identificador' => '3456789', 'razon_social' => 'Consumidor final', 'fecha_emision' => "{$hoy}-10", 'timbrado' => '18399001', 'numero_comprobante' => '001-001-0000502', 'condicion_venta' => 'contado', 'medio_generacion' => 'electronico', 'forma_pago_id' => 1, 'gravado_10' => 85000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            // distribuidora: compras + egreso
            ['empresa_id' => $distribuidora, 'tipo_registro' => 'compras', 'tipo_comprobante_id' => 9, 'categoria_id' => 3, 'identificador_tipo' => 'ruc', 'identificador' => '80066666-4', 'razon_social' => 'Tigo Paraguay SA', 'fecha_emision' => "{$hoy}-04", 'timbrado' => '18455001', 'numero_comprobante' => '001-002-0003301', 'condicion_venta' => 'contado', 'medio_generacion' => 'electronico', 'forma_pago_id' => 4, 'gravado_10' => 180000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            ['empresa_id' => $distribuidora, 'tipo_registro' => 'egresos', 'tipo_comprobante_id' => 9, 'identificador_tipo' => 'ruc', 'identificador' => '80055555-5', 'razon_social' => 'Combustibles del Este SA', 'fecha_emision' => "{$hoy}-12", 'timbrado' => '18455002', 'numero_comprobante' => '001-002-0003302', 'condicion_venta' => 'contado', 'medio_generacion' => 'preimpreso', 'forma_pago_id' => 1, 'gravado_10' => 260000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
            ['empresa_id' => $distribuidora, 'tipo_registro' => 'ventas', 'tipo_comprobante_id' => 9, 'identificador_tipo' => 'ruc', 'identificador' => '80044444-6', 'razon_social' => 'Supermercados del Sur SA', 'fecha_emision' => "{$hoy}-13", 'timbrado' => '18455003', 'numero_comprobante' => '001-002-0003303', 'condicion_venta' => 'credito', 'medio_generacion' => 'electronico', 'forma_pago_id' => 2, 'gravado_10' => 3100000, 'gravado_5' => 0, 'exento' => 0, 'afecta_iva' => 1, 'estado' => 'cargado'],
        ];

        foreach ($filas as $fila) {
            $fila['contador_id'] = $contadorId;
            $comprobantes->insert($fila);
        }

        echo count($filas) . " comprobantes de prueba creados.\n";
    }
}
