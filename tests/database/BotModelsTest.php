<?php

namespace Tests\Database;

use App\Models\BotSesion;
use App\Models\BotVinculacion;
use App\Models\Contador;
use App\Models\Plan;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class BotModelsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    private function crearContador(string $email): array
    {
        $planId     = model(Plan::class)->insert(['slug' => 'test-' . $email, 'nombre' => 'Test', 'limite_clientes' => 10], true);
        $contadores = model(Contador::class);
        $id         = $contadores->insert([
            'razon_social'   => 'Estudio ' . $email,
            'email_contacto' => $email,
            'plan_id'        => $planId,
            'estado'         => 'activo',
        ], true);

        return $contadores->find($id);
    }

    public function testGenerarCodigoVinculacionEsUnicoPorLlamada(): void
    {
        $contador   = $this->crearContador('a@test.local');
        $contadores = model(Contador::class);

        $codigo1 = $contadores->generarCodigoVinculacion($contador['id']);
        $codigo2 = $contadores->generarCodigoVinculacion($contador['id']);

        $this->assertNotSame($codigo1, $codigo2);
        $this->assertSame($codigo2, $contadores->find($contador['id'])['codigo_vinculacion']);
    }

    public function testUnChatSeVinculaAUnContadorYSeResuelvePorChatId(): void
    {
        $contador       = $this->crearContador('a@test.local');
        $vinculaciones  = model(BotVinculacion::class);

        $this->assertNull($vinculaciones->contadorPara('12345'));

        $vinculaciones->insert(['contador_id' => $contador['id'], 'chat_id' => '12345', 'telegram_nombre' => 'Cristian']);

        $this->assertSame($contador['id'], $vinculaciones->contadorPara('12345'));
        $this->assertNull($vinculaciones->contadorPara('otro-chat-cualquiera'));
    }

    public function testBotSesionGuardaYLimpiaElBorrador(): void
    {
        $sesiones = model(BotSesion::class);

        $this->assertNull($sesiones->borrador('chat-1'));

        $sesiones->guardarBorrador('chat-1', ['razon_social' => 'Proveedor X', 'total' => 50000]);

        $borrador = $sesiones->borrador('chat-1');
        $this->assertSame('Proveedor X', $borrador['razon_social']);
        $this->assertSame(50000, $borrador['total']);

        $sesiones->limpiarBorrador('chat-1');
        $this->assertNull($sesiones->borrador('chat-1'));
    }

    public function testParaChatCreaLaSesionSiNoExiste(): void
    {
        $sesiones = model(BotSesion::class);

        $sesion = $sesiones->paraChat('chat-nuevo');

        $this->assertSame('chat-nuevo', $sesion['chat_id']);
        $this->assertNull($sesion['libro']);

        // segunda llamada: misma fila, no crea otra
        $sesion2 = $sesiones->paraChat('chat-nuevo');
        $this->assertSame($sesion['id'], $sesion2['id']);
    }
}
