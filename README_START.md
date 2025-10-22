
# D House POS — New Starter (from scratch, 10–15 mins)

## 1) Start DB (Docker)
```
docker compose up -d
```
MySQL: localhost:3306 (root/secret) • phpMyAdmin: http://localhost:8080

## 2) Load schema
Open phpMyAdmin → SQL → paste:
```
SOURCE db/pos_schema_mysql.sql;
```
or run via CLI.

## 3) Seed sample (tenants, branches, user)
```
INSERT INTO tenants (tenant_id,name,subscription_plan,configuration) VALUES
('TEN-0001','D House of Empanada','Pro', JSON_OBJECT('TaxEnabled', true, 'TaxRate', 0.12));

INSERT INTO branches (branch_id,tenant_id,name) VALUES
('BR-DAET','TEN-0001','Daet'),
('BR-BINAN','TEN-0001','Biñan');

INSERT INTO users (user_id,tenant_id,username,password_hash,role) VALUES
('USR-0001','TEN-0001','admin','admin','admin');

INSERT INTO user_branch_assignments (user_id,tenant_id,branch_id,is_default) VALUES
('USR-0001','TEN-0001','BR-DAET',1);
```

## 4) Serve the app (PHP built-in server)
From this folder:
```
php -S localhost:8000
```
Open http://localhost:8000 — login with `admin` / `admin`.

## 5) Add products & stock
- Insert products into `products` (tenant_id='TEN-0001').
- Map them to branches via `product_branches` (stock_level, price_override).
- Reload page → Menu shows grid. Packaging SKUs won't render <img> (emoji fallback).

## 6) Daily reports
Go to Reports tab; shows today's sum from `transactions`.

This starter is intentionally simple and safe (tenant+branch scoped). Plug your advanced promo/packaging rules later.
