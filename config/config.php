<?php
/**
 * Non-secret configuration. Committed to git - no credentials here.
 * Real secrets (encryption key, admin password hash) live in
 * config.secret.php, which is gitignored and generated at deploy time.
 */

return array(
    'db_path' => __DIR__ . '/../data/agente.sqlite',
    'history_limit' => 20,
    'openai_timeout_seconds' => 30,
    'whatsapp_graph_api_version' => 'v19.0',
    'fallback_reply' => 'Disculpa, tengo un problema técnico en este momento. En breve te atendemos.',
);
