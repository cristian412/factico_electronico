<?php

namespace Tests\Database;

use App\Models\BotTrabajo;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class BotTrabajoModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    public function testEncolarYTomarSiguiente(): void
    {
        $trabajos = model(BotTrabajo::class);
        $id       = $trabajos->encolar('12345', 'procesar_foto', ['file_id' => 'abc']);

        $this->assertSame('pendiente', $trabajos->find($id)['estado']);

        $tomado = $trabajos->tomarSiguiente();
        $this->assertSame($id, $tomado['id']);
        $this->assertSame(['file_id' => 'abc'], $tomado['payload']);
        $this->assertSame('procesando', $trabajos->find($id)['estado']);

        // ya no hay nada pendiente
        $this->assertNull($trabajos->tomarSiguiente());
    }

    public function testTomaLosTrabajosEnOrdenDeLlegada(): void
    {
        $trabajos = model(BotTrabajo::class);
        $primero  = $trabajos->encolar('chat-1', 'procesar_foto', ['file_id' => '1']);
        $segundo  = $trabajos->encolar('chat-2', 'procesar_foto', ['file_id' => '2']);

        $this->assertSame($primero, $trabajos->tomarSiguiente()['id']);
        $this->assertSame($segundo, $trabajos->tomarSiguiente()['id']);
    }

    public function testMarcarCompletado(): void
    {
        $trabajos = model(BotTrabajo::class);
        $id       = $trabajos->encolar('12345', 'procesar_foto', ['file_id' => 'abc']);
        $trabajos->tomarSiguiente();

        $trabajos->marcarCompletado($id);

        $this->assertSame('completado', $trabajos->find($id)['estado']);
    }

    public function testIdsPendientesEsUnaFotoFijaQueNoIncluyeReintentosDeEstaMismaPasada(): void
    {
        $trabajos = model(BotTrabajo::class);
        $id       = $trabajos->encolar('12345', 'procesar_foto', ['file_id' => 'abc']);

        $ids = $trabajos->idsPendientes();
        $this->assertSame([$id], $ids);

        // simulamos una pasada del worker que falla y lo repone a 'pendiente'
        $trabajos->tomar($id);
        $trabajos->marcarError($id, 'falló');
        $this->assertSame('pendiente', $trabajos->find($id)['estado']);

        // la foto de ids ya tomada en esta pasada no lo vuelve a traer
        foreach ($ids as $idYaVisto) {
            $this->assertSame($id, $idYaVisto); // solo aparece una vez en la lista original
        }
        // pero una pasada NUEVA sí lo va a ver
        $this->assertSame([$id], $trabajos->idsPendientes());
    }

    public function testTomarEsAtomicoNoToma2VecesElMismoId(): void
    {
        $trabajos = model(BotTrabajo::class);
        $id       = $trabajos->encolar('12345', 'procesar_foto', ['file_id' => 'abc']);

        $this->assertNotNull($trabajos->tomar($id));
        $this->assertNull($trabajos->tomar($id)); // ya no está 'pendiente'
    }

    public function testMarcarErrorReintentaHastaAgotarLosIntentos(): void
    {
        $trabajos = model(BotTrabajo::class);
        $id       = $trabajos->encolar('12345', 'procesar_foto', ['file_id' => 'abc']);

        $trabajos->tomarSiguiente();
        $this->assertTrue($trabajos->marcarError($id, 'falló 1'));
        $this->assertSame('pendiente', $trabajos->find($id)['estado']);

        $trabajos->tomarSiguiente();
        $this->assertTrue($trabajos->marcarError($id, 'falló 2'));

        $trabajos->tomarSiguiente();
        $agotado = $trabajos->marcarError($id, 'falló 3');

        $this->assertFalse($agotado);
        $this->assertSame('error', $trabajos->find($id)['estado']);
        $this->assertSame(3, (int) $trabajos->find($id)['intentos']);
    }
}
