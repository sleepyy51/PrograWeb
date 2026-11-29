# Render + PostgreSQL Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deploy the app to Render with managed PostgreSQL while keeping local development on MySQL.

**Architecture:** One PDO data path for both engines. The driver comes from `DATABASE_URL` (Render) or `DB_DRIVER` + `DB_*` vars (local MySQL). Schema is created idempotently at container boot for both engines; MySQL sample data stays in `db.sql`.

**Tech Stack:** PHP 8.4, FrankenPHP, PDO (`pdo_mysql`, `pdo_pgsql`), MySQL 8, PostgreSQL, Render Blueprint.

**Spec:** This document (design approved in chat on 2026-11-28).

## Global Constraints

- Local development must keep working with `docker compose up` and MySQL, unchanged.
- No new PHP dependencies; PDO is bundled.
- Session storage must survive redeploys: use the database, not the container filesystem.
- `db.sql` remains the MySQL local schema + seed file.
- API JSON shape must not change.

## Review Focus

- A fresh PostgreSQL database must boot with no manual `psql`.
- Login must work on PostgreSQL (password hash, `activo` boolean, session handler).
- Creating a convocatoria must return the new id on both engines.
- Duplicate project `codigo` must return HTTP 409 on both engines.
- The container must bind to Render's injected `PORT`.

---

### Task 1: PDO connection layer

**Files:**
- Modify: `Backend/conexion_db.php`

**Interfaces:**
- Produces: `Conexion::conectar(): PDO`, `Conexion::driver(PDO $pdo): string` (`mysql` | `pgsql`).
- Consumes: env `DATABASE_URL` or `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSLMODE`.

- [ ] Replace the `mysqli` class with a PDO class that parses `DATABASE_URL` when present and falls back to discrete `DB_*` vars.
- [ ] Verify: `php -l Backend/conexion_db.php`.

### Task 2: Portable SQL in the API

**Files:**
- Modify: `Backend/api.php`

- [ ] Replace every `mysqli_*` call with PDO.
- [ ] Change SQL string literals from `"..."` to `'...'`.
- [ ] Remove bound `? AS monto_pago` params; assign after fetch.
- [ ] Add `RETURNING id` for PostgreSQL inserts; `lastInsertId()` for MySQL.
- [ ] Pass `null` instead of `NULLIF(?, '')` for empty `fecha_terminado`.
- [ ] Detect duplicate `codigo` via SQLSTATE `23505` or MySQL error `1062`.
- [ ] Verify: `php -l Backend/api.php`.

### Task 3: Portable session handler

**Files:**
- Rename: `Backend/session_mysql.php` → `Backend/session_db.php`
- Modify: `Backend/api.php` (session driver values)

- [ ] Implement `DbSessionHandler` with PDO and a per-driver advisory lock (`GET_LOCK` / `pg_advisory_lock(hashtext(?))`).
- [ ] Accept `SESSION_DRIVER=db` and the legacy `mysql` value as DB-backed.
- [ ] Verify: `php -l Backend/session_db.php`.

### Task 4: Boot-time schema

**Files:**
- Create: `Backend/migrate.php`
- Modify: `Backend/docker-bootstrap.php`
- Create: `db-postgres.sql`

- [ ] Add `migrar(PDO $pdo)` with `CREATE TABLE IF NOT EXISTS` DDL for both engines.
- [ ] Bootstrap calls `migrar()` before upserting the admin; upsert uses `ON DUPLICATE KEY` (MySQL) or `ON CONFLICT` (PostgreSQL).
- [ ] Only require `APP_ADMIN_PASSWORD`; credentials may come from `DATABASE_URL`.
- [ ] Verify: `php -l` on both files.

### Task 5: Container, local compose, Render blueprint

**Files:**
- Modify: `Dockerfile`
- Modify: `docker-compose.yml`
- Create: `render.yaml`
- Modify: `.env.example`

- [ ] Install `pdo_mysql` and `pdo_pgsql`; copy `Backend/` whole; run bootstrap from `/app`.
- [ ] Keep the `db` MySQL service and add `DB_DRIVER: mysql` locally.
- [ ] `render.yaml`: Docker web service + free PostgreSQL, `DATABASE_URL` wired, `SESSION_DRIVER=db`, secret admin password.
- [ ] Document `DB_DRIVER` and `DATABASE_URL` in `.env.example`.
- [ ] Verify: `docker compose config -q`.

### Task 6: End-to-end verification

- [ ] Build the image.
- [ ] Run against MySQL seeded with `db.sql`: login, list, create convocatoria, export CSV.
- [ ] Run against a fresh PostgreSQL container: same checks, confirm tables and session rows exist.
- [ ] Commit on `feat/render-postgres`.
