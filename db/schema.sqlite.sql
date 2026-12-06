-- VIZORA Clinic — مخطط قاعدة البيانات (SQLite)
CREATE TABLE IF NOT EXISTS settings (
  skey   TEXT PRIMARY KEY,
  svalue TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS services (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  name             TEXT NOT NULL,
  description      TEXT NOT NULL DEFAULT '',
  duration_minutes INTEGER NOT NULL DEFAULT 20,
  price            REAL NOT NULL DEFAULT 0,
  sort_order       INTEGER NOT NULL DEFAULT 0,
  is_active        INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS hours (
  weekday   INTEGER PRIMARY KEY,           -- 0=الأحد ... 6=السبت
  is_open   INTEGER NOT NULL DEFAULT 1,
  open_from TEXT NOT NULL DEFAULT '10:00',
  open_to   TEXT NOT NULL DEFAULT '18:00'
);

CREATE TABLE IF NOT EXISTS appointments (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  ref        TEXT NOT NULL UNIQUE,
  name       TEXT NOT NULL,
  phone      TEXT NOT NULL,
  service_id INTEGER NOT NULL REFERENCES services(id),
  date       TEXT NOT NULL,                -- YYYY-MM-DD
  time       TEXT NOT NULL,                -- HH:MM
  status     TEXT NOT NULL DEFAULT 'pending',
  notes      TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_appointments_date ON appointments (date, time);
CREATE INDEX IF NOT EXISTS idx_appointments_phone ON appointments (phone);

CREATE TABLE IF NOT EXISTS users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  username      TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  display_name  TEXT NOT NULL DEFAULT '',
  created_at    TEXT NOT NULL
);
