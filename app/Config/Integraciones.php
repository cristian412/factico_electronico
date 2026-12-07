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
    /** Fallback de OpenAiExtractor (ver ExtractorFacturaConFallback) si GPT-4o falla (rate limit, sin crédito, etc.). */
    public string $anthropicApiKey = '';
    public string $setApiKey     = '';
    public string $marangatuApiUrl      = 'https://factico.com.py/marangatu/api';
    public string $marangatuInternalKey = '';

    /** URL y clave del servicio externo ekuatia-emisor (ver EkuatiaEmisorClient). */
    public string $ekuatiaEmisorApiUrl = 'http://localhost:8080';
    public string $ekuatiaEmisorApiKey = '';
}
