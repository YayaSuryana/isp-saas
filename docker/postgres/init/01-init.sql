-- Hanya berjalan saat volume data masih kosong. Database utama dibuat entrypoint dari POSTGRES_DB (isp_saas).
CREATE EXTENSION IF NOT EXISTS postgis;

CREATE DATABASE isp_saas_test;

\connect isp_saas_test
CREATE EXTENSION IF NOT EXISTS postgis;
