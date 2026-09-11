<?php

namespace App\Libraries;

/**
 * El tenant activo durante el request actual. Un filtro de autenticación
 * lo setea apenas resuelve la sesión del usuario logueado; TenantModel lo
 * lee para scopear cada query. Sin tenant seteado (rutas públicas, CLI,
 * tests), los modelos no filtran — así los seeders y comandos de
 * administración siguen pudiendo tocar todo.
 */
class TenantContext
{
    private static ?int $contadorId = null;

    public static function set(?int $contadorId): void
    {
        self::$contadorId = $contadorId;
    }

    public static function get(): ?int
    {
        return self::$contadorId;
    }

    public static function clear(): void
    {
        self::$contadorId = null;
    }
}
