<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Claves de servicios externos que usa el bot de captura (Fase 4).
 * Los valores reales viven en .env (integraciones.*), nunca acá — CI4
 * mapea automáticamente "integraciones.<propiedad>" a estas propiedades
 * por reflexión (BaseConfig), no hace falta ningún __construct().
 */
class Integraciones extends BaseConfig
{
    public string $telegramToken = '';
    public string $openaiApiKey  = '';
    public string $setApiKey     = '';
    public string $marangatuApiUrl      = 'https://factico.com.py/marangatu/api';
    public string $marangatuInternalKey = '';
}
