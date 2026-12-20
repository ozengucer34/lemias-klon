ALTER TABLE content ADD COLUMN details TEXT NOT NULL DEFAULT '{}' CHECK (json_valid(details) AND json_type(details) = 'object');
ALTER TABLE content ADD COLUMN deleted_at INTEGER;
ALTER TABLE users ADD COLUMN email TEXT COLLATE NOCASE;
ALTER TABLE users ADD COLUMN telegram_only INTEGER NOT NULL DEFAULT 0 CHECK (telegram_only IN (0, 1));
ALTER TABLE users ADD COLUMN vip INTEGER NOT NULL DEFAULT 0 CHECK (vip IN (0, 1));
CREATE UNIQUE INDEX users_email ON users(email) WHERE email IS NOT NULL;

CREATE TABLE store_orders (
    id INTEGER PRIMARY KEY,
    content_id INTEGER NOT NULL REFERENCES content(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    title TEXT NOT NULL,
    price INTEGER NOT NULL CHECK (price > 0),
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at INTEGER NOT NULL
) STRICT;
CREATE UNIQUE INDEX store_pending ON store_orders(user_id, content_id) WHERE status = 'pending';

CREATE TABLE ticket_claims (
    id INTEGER PRIMARY KEY,
    content_id INTEGER NOT NULL REFERENCES content(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    amount INTEGER NOT NULL CHECK (amount > 0),
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    sponsor_account TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    first_number INTEGER,
    created_at INTEGER NOT NULL
) STRICT;
CREATE UNIQUE INDEX ticket_pending ON ticket_claims(user_id, content_id) WHERE status = 'pending';
CREATE INDEX ticket_content_status ON ticket_claims(content_id, status);

CREATE TABLE replay_submissions (
    content_id INTEGER PRIMARY KEY REFERENCES content(id),
    user_id INTEGER NOT NULL REFERENCES users(id)
) STRICT;

CREATE TABLE daily_spins (
    user_id INTEGER NOT NULL REFERENCES users(id),
    spin_date TEXT NOT NULL,
    points INTEGER NOT NULL CHECK (points > 0),
    PRIMARY KEY (user_id, spin_date)
) STRICT, WITHOUT ROWID;

CREATE TABLE game_wallets (
    user_id INTEGER NOT NULL REFERENCES users(id),
    month TEXT NOT NULL,
    balance INTEGER NOT NULL CHECK (balance >= 0),
    PRIMARY KEY (user_id, month)
) STRICT, WITHOUT ROWID;
CREATE INDEX game_wallet_ranking ON game_wallets(month, balance DESC);

CREATE TABLE game_rounds (
    user_id INTEGER NOT NULL REFERENCES users(id),
    game_id INTEGER NOT NULL REFERENCES content(id),
    month TEXT NOT NULL,
    step INTEGER NOT NULL CHECK (step > 0),
    bet INTEGER NOT NULL CHECK (bet > 0),
    state TEXT NOT NULL CHECK (json_valid(state) AND json_type(state) = 'object'),
    finished INTEGER NOT NULL CHECK (finished IN (0, 1)),
    reward INTEGER NOT NULL CHECK (reward >= 0),
    label TEXT NOT NULL,
    PRIMARY KEY (user_id, game_id, month)
) STRICT, WITHOUT ROWID;
CREATE INDEX game_rounds_open ON game_rounds(game_id, month) WHERE finished = 0;

CREATE TABLE telegram_accounts (
    telegram_id TEXT PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id)
) STRICT, WITHOUT ROWID;
CREATE TABLE telegram_logins (
    digest TEXT PRIMARY KEY,
    purpose TEXT NOT NULL CHECK (purpose IN ('login', 'register', 'link', 'recover')),
    bound_user INTEGER REFERENCES users(id),
    match_code TEXT NOT NULL,
    expires_at INTEGER NOT NULL,
    telegram_id TEXT,
    display_name TEXT,
    status TEXT NOT NULL DEFAULT 'waiting' CHECK (status IN ('waiting', 'confirming', 'approved', 'cancelled'))
) STRICT, WITHOUT ROWID;
CREATE INDEX telegram_login_expiry ON telegram_logins(expires_at);

PRAGMA user_version = 4;
