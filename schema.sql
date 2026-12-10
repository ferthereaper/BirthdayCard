-- Run this ONCE in Supabase > SQL Editor.
-- It keeps your existing table and adds what the app needs.

-- 1) A row id so each visit updates its own row (also a primary key).
alter table input_ultah add column if not exists id bigserial primary key;

-- 2) Housekeeping columns.
alter table input_ultah add column if not exists created_at timestamptz not null default now();
alter table input_ultah add column if not exists updated_at timestamptz not null default now();

-- 3) True only after the recipient taps "Share with the sender".
alter table input_ultah add column if not exists foto_dikirim boolean not null default false;

-- 4) The small note the recipient can leave for the sender.
alter table input_ultah add column if not exists catatan text;

-- 5) IMPORTANT: lock the table from Supabase's public API (anon key).
--    The PHP backend connects directly as the postgres role, which is
--    not affected by this, so the app keeps working while nobody else can read
--    the answers or the photo.
alter table input_ultah enable row level security;
