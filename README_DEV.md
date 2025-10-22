# DEV README (short)

Run app:
  php -S 127.0.0.1:8000 -t .
  open: http://127.0.0.1:8000

Database:
  docker compose up -d
  phpMyAdmin: http://localhost:8080
  MySQL: 127.0.0.1 | user: root | pass: secret

Seed (paste in phpMyAdmin  SQL):
  INSERT INTO tenants (tenant_id,name,subscription_plan,configuration) VALUES
  ('TEN-0001','D House of Empanada','Pro', JSON_OBJECT('TaxEnabled', true, 'TaxRate', 0.12));
  INSERT INTO branches (branch_id,tenant_id,name) VALUES
  ('BR-DAET','TEN-0001','Daet'),('BR-BINAN','TEN-0001','Biñan');
  INSERT INTO users (user_id,tenant_id,username,password_hash,role) VALUES
  ('USR-0001','TEN-0001','admin','admin','admin');
  INSERT INTO user_branch_assignments (user_id,tenant_id,branch_id,is_default) VALUES
  ('USR-0001','TEN-0001','BR-DAET',1);
