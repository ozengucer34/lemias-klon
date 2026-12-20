CREATE TABLE portal_content (
    id INTEGER PRIMARY KEY,
    kind TEXT NOT NULL CHECK (kind IN (
        'streamer', 'clip', 'announcement', 'page', 'menu', 'social', 'slide',
        'sponsor', 'raffle', 'ticket', 'store', 'game', 'duel', 'bonus', 'tournament', 'community'
    )),
    slug TEXT NOT NULL,
    title TEXT NOT NULL,
    subtitle TEXT NOT NULL,
    body TEXT NOT NULL,
    url TEXT NOT NULL,
    media_id TEXT REFERENCES media(id),
    sort_order INTEGER NOT NULL DEFAULT 0,
    visible INTEGER NOT NULL DEFAULT 1 CHECK (visible IN (0, 1)),
    updated_at INTEGER NOT NULL,
    UNIQUE (kind, slug)
) STRICT;

INSERT INTO portal_content (id, kind, slug, title, subtitle, body, url, media_id, sort_order, visible, updated_at)
    SELECT id, kind, slug, title, subtitle, body, url, media_id, sort_order, visible, updated_at FROM content;
DROP TABLE content;
ALTER TABLE portal_content RENAME TO content;
CREATE INDEX content_listing ON content(kind, visible, sort_order, id);

ALTER TABLE users ADD COLUMN points INTEGER NOT NULL DEFAULT 0 CHECK (points >= 0);

CREATE TABLE chat_messages (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    message TEXT NOT NULL CHECK (length(message) BETWEEN 1 AND 280),
    visible INTEGER NOT NULL DEFAULT 1 CHECK (visible IN (0, 1)),
    created_at INTEGER NOT NULL
) STRICT;
CREATE INDEX chat_visible ON chat_messages(visible, id);

CREATE TABLE promo_codes (
    id INTEGER PRIMARY KEY,
    digest TEXT NOT NULL UNIQUE,
    label TEXT NOT NULL,
    points INTEGER NOT NULL CHECK (points BETWEEN 1 AND 1000000),
    max_uses INTEGER NOT NULL CHECK (max_uses BETWEEN 1 AND 100000),
    active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    created_at INTEGER NOT NULL
) STRICT;

CREATE TABLE promo_claims (
    code_id INTEGER NOT NULL REFERENCES promo_codes(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    points INTEGER NOT NULL CHECK (points > 0),
    claimed_at INTEGER NOT NULL,
    PRIMARY KEY (code_id, user_id)
) STRICT, WITHOUT ROWID;

CREATE TABLE event_entries (
    content_id INTEGER NOT NULL REFERENCES content(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    joined_at INTEGER NOT NULL,
    PRIMARY KEY (content_id, user_id)
) STRICT, WITHOUT ROWID;
CREATE INDEX event_entries_member ON event_entries(user_id, joined_at);

PRAGMA user_version = 3;
