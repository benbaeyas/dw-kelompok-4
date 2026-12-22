const APP = {
  kelompok: 'DW Kelompok 4 - AdventureWorks',
  apiUrl: 'api/api.php',
  // Memakai VirtualHost :82 (ProxyPass /olap/ -> http://127.0.0.1:8080/olap/)
  // Jika mengakses langsung tanpa VirtualHost, ubah ke 'http://127.0.0.1:8080/olap/view.jsp'
  olapBaseUrl: '/olap/view.jsp'
};
const olapLink = (q) => `${APP.olapBaseUrl}?query=${encodeURIComponent(q)}`;
