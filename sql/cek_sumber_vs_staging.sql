-- =====================================================================
-- sql/cek_sumber_vs_staging.sql
-- Membandingkan jumlah baris 13 tabel sumber (dump-adventureworks)
-- terhadap 13 tabel staging (adn_kl4-v2) dalam satu query utuh.
-- Bisa langsung dijalankan di database mana pun di tab SQL phpMyAdmin.
-- =====================================================================

SELECT tabel_sumber,
       tabel_staging,
       baris_sumber,
       baris_staging,
       (baris_sumber - baris_staging) AS selisih,
       CASE WHEN baris_sumber = baris_staging THEN 'COCOK' ELSE 'TIDAK COCOK' END AS status
FROM (
  SELECT 'sales_salesperson' AS tabel_sumber, 'stg_salesperson' AS tabel_staging,
         (SELECT COUNT(*) FROM `dump-adventureworks`.sales_salesperson) AS baris_sumber,
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_salesperson) AS baris_staging
  UNION ALL
  SELECT 'sales_salespersonquotahistory', 'stg_salespersonquotahistory',
         (SELECT COUNT(*) FROM `dump-adventureworks`.sales_salespersonquotahistory),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_salespersonquotahistory)
  UNION ALL
  SELECT 'sales_salesterritory', 'stg_salesterritory',
         (SELECT COUNT(*) FROM `dump-adventureworks`.sales_salesterritory),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_salesterritory)
  UNION ALL
  SELECT 'sales_salesterritoryhistory', 'stg_salesterritoryhistory',
         (SELECT COUNT(*) FROM `dump-adventureworks`.sales_salesterritoryhistory),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_salesterritoryhistory)
  UNION ALL
  SELECT 'person_countryregion', 'stg_countryregion',
         (SELECT COUNT(*) FROM `dump-adventureworks`.person_countryregion),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_countryregion)
  UNION ALL
  SELECT 'person_person', 'stg_person',
         (SELECT COUNT(*) FROM `dump-adventureworks`.person_person),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_person)
  UNION ALL
  SELECT 'humanresources_employee', 'stg_employee',
         (SELECT COUNT(*) FROM `dump-adventureworks`.humanresources_employee),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_employee)
  UNION ALL
  SELECT 'production_product', 'stg_product',
         (SELECT COUNT(*) FROM `dump-adventureworks`.production_product),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_product)
  UNION ALL
  SELECT 'production_productsubcategory', 'stg_productsubcategory',
         (SELECT COUNT(*) FROM `dump-adventureworks`.production_productsubcategory),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_productsubcategory)
  UNION ALL
  SELECT 'production_productcategory', 'stg_productcategory',
         (SELECT COUNT(*) FROM `dump-adventureworks`.production_productcategory),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_productcategory)
  UNION ALL
  SELECT 'production_productmodel', 'stg_productmodel',
         (SELECT COUNT(*) FROM `dump-adventureworks`.production_productmodel),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_productmodel)
  UNION ALL
  SELECT 'sales_salesorderheader', 'stg_salesorderheader',
         (SELECT COUNT(*) FROM `dump-adventureworks`.sales_salesorderheader),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_salesorderheader)
  UNION ALL
  SELECT 'sales_salesorderdetail', 'stg_salesorderdetail',
         (SELECT COUNT(*) FROM `dump-adventureworks`.sales_salesorderdetail),
         (SELECT COUNT(*) FROM `adn_kl4-v2`.stg_salesorderdetail)
) cek;
