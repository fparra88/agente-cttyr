CREATE TABLE IF NOT EXISTS config (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    agent_name TEXT NOT NULL DEFAULT 'Agente',
    system_prompt TEXT NOT NULL DEFAULT '',
    openai_api_key TEXT,
    openai_model TEXT NOT NULL DEFAULT 'gpt-4o-mini',
    wa_phone_number_id TEXT,
    wa_access_token TEXT,
    wa_verify_token TEXT,
    wa_app_secret TEXT,
    wa_business_account_id TEXT,
    admin_username TEXT NOT NULL DEFAULT 'admin',
    admin_password_hash TEXT,
    updated_at TEXT
);

CREATE TABLE IF NOT EXISTS conversations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    wa_number TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL,
    last_message_at TEXT
);

CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    conversation_id INTEGER NOT NULL REFERENCES conversations(id),
    direction TEXT NOT NULL CHECK (direction IN ('inbound','outbound')),
    role TEXT NOT NULL CHECK (role IN ('user','assistant','system')),
    body TEXT NOT NULL,
    provider_message_id TEXT,
    status TEXT,
    error_message TEXT,
    created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_messages_conv ON messages(conversation_id, created_at);
