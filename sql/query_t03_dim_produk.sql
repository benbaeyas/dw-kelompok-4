-- t03_dim_produk (SCD Tipe 1 — termasuk model, warna, standard_cost)
-- Query yang sama persis dengan langkah in_dim_produk pada t03_dim_produk.ktr (koneksi: adn_kl4-v2).

SELECT p.productid                                      AS product_id,
       p.name                                           AS nama_produk,
       p.productnumber                                  AS nomor_produk,
       COALESCE(ps.name, 'Tanpa Sub Kategori')          AS sub_kategori,
       COALESCE(pc.name, 'Tanpa Kategori')              AS kategori,
       COALESCE(pm.name, 'Tanpa Model')                 AS model,
       COALESCE(NULLIF(TRIM(p.color), ''), 'Tidak ada') AS warna,
       COALESCE(p.standardcost, 0)                      AS standard_cost,
       COALESCE(p.listprice, 0)                         AS list_price
FROM stg_product p
LEFT JOIN stg_productsubcategory ps ON ps.productsubcategoryid = p.productsubcategoryid
LEFT JOIN stg_productcategory    pc ON pc.productcategoryid    = ps.productcategoryid
LEFT JOIN stg_productmodel       pm ON pm.productmodelid       = p.productmodelid
ORDER BY p.productid;
