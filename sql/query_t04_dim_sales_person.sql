-- t04_dim_sales_person (SCD Tipe 2: jabatan, manager_id, nama_manager, komisi_pct, bonus
--                     | SCD Tipe 1: nama_lengkap, tanggal_masuk, gender)
-- Query yang sama persis dengan langkah in_bandingkan_staging_dim pada t04_dim_sales_person.ktr (koneksi: adn_kl4-v2).

WITH emp_mgr AS (
  SELECT e.businessentityid,
         e.jobtitle,
         e.hiredate,
         COALESCE(NULLIF(TRIM(e.gender), ''), 'U') AS gender,
         COALESCE(m.businessentityid, -1) AS manager_id,
         COALESCE(NULLIF(TRIM(CONCAT_WS(' ', mp.firstname, mp.middlename, mp.lastname)), ''),
                  'Tidak diketahui') AS nama_manager
  FROM stg_employee e
  LEFT JOIN stg_employee m
    ON m.organizationnode = CONCAT(
         SUBSTRING_INDEX(
           TRIM(TRAILING '/' FROM e.organizationnode),
           '/',
           CHAR_LENGTH(TRIM(TRAILING '/' FROM e.organizationnode))
             - CHAR_LENGTH(REPLACE(TRIM(TRAILING '/' FROM e.organizationnode), '/', ''))
         ),
         '/'
       )
  LEFT JOIN stg_person mp ON mp.businessentityid = m.businessentityid
),
sumber AS (
  SELECT sp.businessentityid                                                                  AS business_entity_id,
         COALESCE(NULLIF(TRIM(CONCAT_WS(' ', p.firstname, p.middlename, p.lastname)), ''),
                  'Tidak diketahui')                                                          AS nama_lengkap,
         COALESCE(NULLIF(TRIM(e.jobtitle), ''), 'Tidak diketahui')                            AS jabatan,
         COALESCE(e.gender, 'U')                                                              AS gender,
         COALESCE(e.manager_id, -1)                                                           AS manager_id,
         COALESCE(e.nama_manager, 'Tidak diketahui')                                          AS nama_manager,
         COALESCE(e.hiredate, DATE('1900-01-01'))                                             AS tanggal_masuk,
         CAST(COALESCE(sp.commissionpct, 0) AS DECIMAL(5,4))                                  AS komisi_pct,
         CAST(COALESCE(sp.bonus, 0) AS DECIMAL(14,4))                                         AS bonus
  FROM stg_salesperson sp
  LEFT JOIN stg_person p ON p.businessentityid = sp.businessentityid
  LEFT JOIN emp_mgr    e ON e.businessentityid = sp.businessentityid
)
SELECT s.business_entity_id,
       s.nama_lengkap,
       s.jabatan,
       s.gender,
       s.manager_id,
       s.nama_manager,
       s.tanggal_masuk,
       s.komisi_pct,
       s.bonus,
       d.sales_person_key                                                                     AS old_sales_person_key,
       CASE
         WHEN d.sales_person_key IS NULL THEN 'BARU'
         WHEN d.jabatan <> (s.jabatan COLLATE utf8mb4_unicode_ci)
           OR d.manager_id <> s.manager_id
           OR d.nama_manager <> (s.nama_manager COLLATE utf8mb4_unicode_ci)
           OR d.komisi_pct <> s.komisi_pct
           OR d.bonus <> s.bonus THEN 'UBAH_TIPE2'
         WHEN d.nama_lengkap <> (s.nama_lengkap COLLATE utf8mb4_unicode_ci)
           OR d.tanggal_masuk <> s.tanggal_masuk
           OR d.gender <> (s.gender COLLATE utf8mb4_unicode_ci) THEN 'UBAH_TIPE1'
         ELSE 'SAMA'
       END                                                                                    AS status_scd,
       CASE
         WHEN d.sales_person_key IS NULL THEN DATE('1900-01-01')
         ELSE CURDATE()
       END                                                                                    AS new_effective_date,
       DATE('9999-12-31')                                                                     AS new_expiry_date,
       GREATEST(COALESCE(d.row_effective_date, DATE('1900-01-01')),
                DATE_SUB(CURDATE(), INTERVAL 1 DAY))                                          AS closed_expiry_date
FROM sumber s
LEFT JOIN dim_sales_person d
  ON d.business_entity_id = s.business_entity_id
 AND d.row_expiry_date = '9999-12-31'
ORDER BY s.business_entity_id;
