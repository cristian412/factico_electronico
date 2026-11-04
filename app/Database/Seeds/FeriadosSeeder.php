<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Feriados nacionales de Paraguay, un año a la vez — fuente primaria
 * las resoluciones/decretos del Poder Ejecutivo, no un cálculo propio
 * (los "trasladables" se deciden por decreto cada año, no hay fórmula).
 * Re-ejecutable: upsertPorFecha no duplica si ya existe esa fecha.
 *
 * **Mantenimiento**: agregar el año siguiente acá cuando el Poder
 * Ejecutivo publique los decretos de traslado (normalmente entre
 * diciembre y el año en curso) — no hay nada automático.
 *
 * 2026, verificado contra el listado oficial de la Bolsa de Valores de
 * Asunción (coincide con los decretos de traslado 6215 y 6601) más la
 * cobertura de prensa de cada decreto:
 * - Año Nuevo, Jueves/Viernes Santo, 1° de Mayo, Independencia (14 y
 *   15 de mayo), Paz del Chaco, Fundación de Asunción, Virgen de
 *   Caacupé y Navidad: fechas fijas, no trasladables.
 * - Día de los Héroes: ley dice 1° de marzo (domingo 2026) → trasladado
 *   al lunes 2 de marzo.
 * - Día de la Jura de la Constitución Nacional (feriado nuevo desde
 *   2026): ley dice 20 de junio (sábado 2026) → Decreto 6.215 lo
 *   trasladó al lunes 22 de junio.
 * - Batalla de Boquerón: ley dice 29 de setiembre (martes 2026) →
 *   Decreto 6.601 (20/08/2026) lo trasladó al lunes 28 de setiembre.
 * - Feriado adicional por el triunfo de la Selección ante Alemania en
 *   el Mundial 2026: Decreto 6.280, martes 30 de junio de 2026 — es un
 *   feriado puntual de ese año, no una fecha que vuelva a repetirse.
 */
class FeriadosSeeder extends Seeder
{
    public function run()
    {
        $this->upsertPorFecha([
            ['fecha' => '2026-01-01', 'descripcion' => 'Año Nuevo'],
            ['fecha' => '2026-03-02', 'descripcion' => 'Día de los Héroes (trasladado del 1° de marzo)'],
            ['fecha' => '2026-04-02', 'descripcion' => 'Jueves Santo'],
            ['fecha' => '2026-04-03', 'descripcion' => 'Viernes Santo'],
            ['fecha' => '2026-05-01', 'descripcion' => 'Día del Trabajador'],
            ['fecha' => '2026-05-14', 'descripcion' => 'Día de la Independencia (víspera)'],
            ['fecha' => '2026-05-15', 'descripcion' => 'Día de la Independencia'],
            ['fecha' => '2026-06-12', 'descripcion' => 'Paz del Chaco'],
            ['fecha' => '2026-06-22', 'descripcion' => 'Día de la Jura de la Constitución Nacional (trasladado del 20 de junio, Decreto 6.215)'],
            ['fecha' => '2026-06-30', 'descripcion' => 'Feriado nacional por el triunfo de la Selección ante Alemania, Mundial 2026 (Decreto 6.280)'],
            ['fecha' => '2026-08-15', 'descripcion' => 'Fundación de Asunción'],
            ['fecha' => '2026-09-28', 'descripcion' => 'Batalla de Boquerón (trasladado del 29 de setiembre, Decreto 6.601)'],
            ['fecha' => '2026-12-08', 'descripcion' => 'Virgen de Caacupé'],
            ['fecha' => '2026-12-25', 'descripcion' => 'Navidad'],
        ]);
    }

    /** @param list<array{fecha: string, descripcion: string}> $feriados */
    private function upsertPorFecha(array $feriados): void
    {
        foreach ($feriados as $feriado) {
            $existe = $this->db->table('feriados')->where('fecha', $feriado['fecha'])->get()->getRow();

            if ($existe) {
                continue;
            }

            $this->db->table('feriados')->insert([
                'fecha'       => $feriado['fecha'],
                'descripcion' => $feriado['descripcion'],
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
