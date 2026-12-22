-- t01_ekstrak: 13 pasang Table input (koneksi: dump-adventureworks_kel4)
-- -> Table output (koneksi: adn_kl4-v2, Truncate table = Y).

-- 1. ke stg_salesperson
SELECT businessentityid, territoryid, salesquota, bonus, commissionpct
FROM sales_salesperson;

-- 2. ke stg_salespersonquotahistory
SELECT businessentityid,
       DATE_FORMAT(quotadate, '%Y-%m-%d') AS quotadate,
       salesquota
FROM sales_salespersonquotahistory;

-- 3. ke stg_salesterritory
SELECT territoryid, name, countryregioncode, `Group` AS grup
FROM sales_salesterritory;

-- 4. ke stg_salesterritoryhistory
SELECT businessentityid, territoryid,
       DATE_FORMAT(startdate, '%Y-%m-%d') AS startdate,
       DATE_FORMAT(enddate, '%Y-%m-%d') AS enddate
FROM sales_salesterritoryhistory;

-- 5. ke stg_countryregion
SELECT countryregioncode, name
FROM person_countryregion;

-- 6. ke stg_person
SELECT businessentityid, firstname, middlename, lastname
FROM person_person;

-- 7. ke stg_employee (termasuk gender & organizationnode untuk hierarki manager)
SELECT businessentityid, jobtitle,
       DATE_FORMAT(hiredate, '%Y-%m-%d') AS hiredate,
       gender, organizationnode
FROM humanresources_employee;

-- 8. ke stg_product (termasuk color, standardcost, productmodelid)
SELECT productid, name, productnumber, color, standardcost, listprice,
       productsubcategoryid, productmodelid
FROM production_product;

-- 9. ke stg_productsubcategory
SELECT productsubcategoryid, productcategoryid, name
FROM production_productsubcategory;

-- 10. ke stg_productcategory
SELECT productcategoryid, name
FROM production_productcategory;

-- 11. ke stg_productmodel
SELECT productmodelid, name
FROM production_productmodel;

-- 12. ke stg_salesorderheader
SELECT salesorderid,
       DATE_FORMAT(orderdate, '%Y-%m-%d') AS orderdate,
       salespersonid, territoryid,
       CAST(onlineorderflag AS UNSIGNED) AS onlineorderflag
FROM sales_salesorderheader;

-- 13. ke stg_salesorderdetail
SELECT salesorderid, salesorderdetailid, productid, orderqty, unitprice, unitpricediscount
FROM sales_salesorderdetail;
