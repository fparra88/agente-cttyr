# agente

Servicio PHP standalone: agente de WhatsApp (Meta Cloud API) + OpenAI, con un
panel de administración de una sola página (nombre del agente, system
prompt, API key de OpenAI, credenciales de WhatsApp). Sin framework, sin
dependencias externas - solo PHP + SQLite (vía PDO) + cURL.

Inspirado conceptualmente en el flujo de `services/agente` de sameva-server
(mensaje entra → se arma el prompt con historial → se llama al LLM → se
responde por el canal → se registra), pero reescrito desde cero: un solo
tenant, sin BD multi-tenant, sin Anthropic, sin herramientas de
calendario/créditos/escalación.

## Requisitos

- PHP 7.4+ con `pdo_sqlite`, `openssl`, `curl`, `session`.
- El document root del servidor debe apuntar a `public/`, no a la raíz del
  repo (`src/`, `config/`, `data/`, `schema/` quedan fuera del árbol
  servible por diseño).

## Arranque local / deploy

```bash
cp config/config.secret.php.example config/config.secret.php
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"      # -> encryption_key_base64
```

Edita `config/config.secret.php` con ese valor (es solo la clave de
cifrado de los secretos guardados en la BD - API keys, access tokens - no
las credenciales de login). El archivo de BD (`data/agente.sqlite`) y sus
tablas se crean solos en la primera petición.

Luego siembra la cuenta admin inicial (una sola vez por entorno):

```bash
php bin/seed_admin.php <usuario> <password>
```

Las credenciales de login viven en la BD, así que una vez dentro del panel
se pueden cambiar en **Cuenta** sin volver a tocar la terminal. Si alguna
vez te quedas sin acceso, `bin/seed_admin.php` también sirve para
restablecerlas.

## Configurar el webhook en Meta for Developers

1. Entra al panel (`/admin/settings.php`) y llena: nombre del agente,
   system prompt, API key de OpenAI, y las credenciales de WhatsApp
   (`phone_number_id`, `access_token`, `verify_token` - inventa uno propio,
   `app_secret`, `business_account_id`).
2. En Meta for Developers, configura el webhook con:
   - Callback URL: `https://tu-dominio/webhook.php`
   - Verify token: el mismo que guardaste en el panel.
   - Suscríbete al campo `messages`.

La firma `X-Hub-Signature-256` de cada POST entrante se valida siempre
contra `app_secret` - no hay forma de desactivar esa verificación.

## Estructura

```
public/           document root
  index.php       redirige a admin/settings.php
  webhook.php     GET verify + POST inbound de Meta
  admin/          panel de configuración (login por sesión)
src/              clases PHP (Config, Crypto, Database, Auth, WhatsAppClient,
                  OpenAIClient, ConversationStore)
config/           config.php (no secreto, versionado) + config.secret.php
                  (secretos, gitignored, generado en el deploy)
schema/           schema.sql
data/             agente.sqlite + agente.log (gitignored)
```
