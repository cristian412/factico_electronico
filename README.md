# FACTICO CONTABLE

Software de gestión para estudios contables paraguayos: clientes fiscales y sus credenciales de portales del Estado, comprobantes con desglose de IVA, archivo de documentos por período, cobros y un bot de Telegram que factura por OCR.

En refactorización de CodeIgniter 3 (mono-estudio) a CodeIgniter 4 (SaaS multi-contador). Ver el plan de trabajo completo y las decisiones de arquitectura en el artefacto **Refactorización FACTICO**.

## Estructura del repo

- `app/`, `public/`, `spark`, `vendor/` — la app nueva en CodeIgniter 4 (instalada vía `composer create-project codeigniter4/appstarter`).
- `legacy/ci3-app/` — la app vieja en CodeIgniter 3, de referencia mientras se porta módulo a módulo. No se toca salvo para consultar cómo funciona algo.
- `legacy/esquema.sql` — dump original de la base (MariaDB, exportado con Adminer). Se usa para poblar la base de desarrollo.
- `docker-compose.yml` — alternativa a la instalación nativa de MariaDB, para cuando haya Docker Desktop o Colima disponible.

## Servidor de desarrollo

**Base de datos** (MariaDB nativo vía Homebrew):

```bash
brew services start mariadb
```

**Aplicación** (servidor embebido de CodeIgniter):

```bash
php spark serve
```

Por defecto queda en `http://localhost:8080`.

## Setup desde cero

1. Copiar `env` a `.env` y ajustar `app.baseURL` y `database.default.*`.
2. Levantar MariaDB y cargar `legacy/esquema.sql` en la base configurada en `.env`.
3. `composer install`
4. `php spark serve`
