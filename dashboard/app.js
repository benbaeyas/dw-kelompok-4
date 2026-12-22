// Palet semantik konsisten: biru/hijau positif, kuning warning/target, merah negatif, slate netral
const PALET = {
  blue:      '#3B82F6',
  blueSoft:  'rgba(59, 130, 246, 0.22)',
  green:     '#10B981',
  greenSoft: 'rgba(16, 185, 129, 0.22)',
  amber:     '#F59E0B',
  amberSoft: 'rgba(245, 158, 11, 0.22)',
  red:       '#EF4444',
  redSoft:   'rgba(239, 68, 68, 0.22)',
  slate:     '#64748B',
  slateSoft: 'rgba(100, 116, 139, 0.24)',
  peach:     '#EAB393',
  grid:      'rgba(122, 124, 130, 0.16)',
  zeroLine:  'rgba(226, 232, 240, 0.55)',
  text:      '#A1A1AA',
  textLight: '#E2E8F0',
  posLabel:  '#34D399',
  negLabel:  '#F87171',
  mutedLabel:'#A1A1AA'
};

const WARNA = [PALET.blue, PALET.amber, PALET.green, PALET.slate, PALET.red];
const charts = {};
const THEME_KEY = 'dw_kl4_theme';

function getTheme() {
  try {
    const saved = localStorage.getItem(THEME_KEY);
    return saved === 'light' ? 'light' : 'dark';
  } catch (e) {
    return 'dark';
  }
}

function syncChartTheme(theme) {
  const isLight = theme === 'light';
  PALET.grid       = isLight ? 'rgba(148, 163, 184, 0.26)' : 'rgba(122, 124, 130, 0.16)';
  PALET.zeroLine   = isLight ? '#334155' : 'rgba(226, 232, 240, 0.55)';
  PALET.text       = isLight ? '#475569' : '#A1A1AA';
  PALET.textLight  = isLight ? '#0F172A' : '#E2E8F0';
  PALET.posLabel   = isLight ? '#047857' : '#34D399';
  PALET.negLabel   = isLight ? '#B91C1C' : '#F87171';
  PALET.mutedLabel = isLight ? '#475569' : '#A1A1AA';
  PALET.blue       = isLight ? '#2563EB' : '#3B82F6';
  PALET.blueSoft   = isLight ? 'rgba(37, 99, 235, 0.18)' : 'rgba(59, 130, 246, 0.20)';
  PALET.green      = isLight ? '#059669' : '#10B981';
  PALET.greenSoft  = isLight ? 'rgba(5, 150, 105, 0.18)' : 'rgba(16, 185, 129, 0.20)';
  PALET.amber      = isLight ? '#D97706' : '#F59E0B';
  PALET.amberSoft  = isLight ? 'rgba(217, 119, 6, 0.18)' : 'rgba(245, 158, 11, 0.20)';
  PALET.red        = isLight ? '#DC2626' : '#EF4444';
  PALET.redSoft    = isLight ? 'rgba(220, 38, 38, 0.18)' : 'rgba(239, 68, 68, 0.20)';

  if (typeof Chart !== 'undefined') {
    Chart.defaults.color = PALET.text;
    Chart.defaults.borderColor = PALET.grid;
    Chart.defaults.font.family = "'Inter', system-ui, -apple-system, sans-serif";
    Chart.defaults.font.size = 11.5;
    Chart.defaults.elements.bar.borderRadius = 5;
    Chart.defaults.elements.bar.borderSkipped = false;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.pointStyle = 'circle';
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.boxHeight = 8;
    Chart.defaults.plugins.legend.labels.padding = 14;
    Chart.defaults.plugins.legend.labels.color = PALET.textLight;
    Chart.defaults.plugins.tooltip.backgroundColor = isLight ? '#F8FAFC' : 'rgba(15, 23, 42, 0.97)';
    Chart.defaults.plugins.tooltip.titleColor = isLight ? '#0F172A' : '#FFFFFF';
    Chart.defaults.plugins.tooltip.bodyColor = isLight ? '#334155' : '#E2E8F0';
    Chart.defaults.plugins.tooltip.footerColor = isLight ? '#475569' : '#CBD5E1';
    Chart.defaults.plugins.tooltip.borderColor = isLight ? '#64748B' : 'rgba(148, 163, 184, 0.42)';
    Chart.defaults.plugins.tooltip.borderWidth = isLight ? 1.5 : 1;
    Chart.defaults.plugins.tooltip.padding = 11;
    Chart.defaults.plugins.tooltip.cornerRadius = 9;
    Chart.defaults.plugins.tooltip.boxPadding = 4;
  }
}

function applyTheme(theme, notify = true) {
  const t = theme === 'light' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', t);
  try { localStorage.setItem(THEME_KEY, t); } catch (e) {}
  syncChartTheme(t);
  document.querySelectorAll('.theme-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.themeChoice === t);
  });
  if (notify) {
    window.dispatchEvent(new CustomEvent('dw-theme-change', { detail: { theme: t } }));
  }
}

applyTheme(getTheme(), false);

const fmt = {
  rp:   (v) => v == null ? '-' : (Number(v) < 0 ? '-$' : '$') + Math.abs(Number(v)).toLocaleString('en-US', { maximumFractionDigits: 0 }),
  rp2:  (v) => v == null ? '-' : (Number(v) < 0 ? '-$' : '$') + Math.abs(Number(v)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
  jt:   (v) => v == null ? '-' : (Number(v) < 0 ? '-$' : '$') + (Math.abs(Number(v)) / 1e6).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' jt',
  bil:  (v) => v == null ? '-' : Math.round(Number(v)).toLocaleString('id-ID'),
  pct:  (v) => v == null ? '-' : (Number(v) * 100).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%',
  pct2: (v) => v == null ? '-' : (Number(v) * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%',
  th:   (v) => v == null ? '-' : String(v),
  teks: (v) => v == null ? '-' : String(v),
  tgl:  (v) => v == null ? '-' : new Date(v).toLocaleDateString('id-ID', { year: 'numeric', month: 'short' })
};

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));

async function api(q, params = {}) {
  const url = new URL(APP.apiUrl, location.href);
  url.searchParams.set('q', q);
  Object.entries(params).forEach(([k, v]) => { if (v !== '' && v != null) url.searchParams.set(k, v); });
  const res = await fetch(url);
  const data = await res.json();
  if (!res.ok || data.error) throw new Error(data.error || `HTTP ${res.status}`);
  return data;
}

function renderNav(aktif) {
  const curTheme = getTheme();
  document.getElementById('appnav').innerHTML = `
    <aside class="sidenav">
      <div class="sidenav-top">
        <a class="brand" href="index.html">
          <span class="brand-mark">DW</span>
          <span class="brand-text">
            <span class="brand-title">DW Kelompok 4</span>
            <span class="brand-sub">AdventureWorks</span>
          </span>
        </a>
        <div>
          <div class="nav-label">Navigasi</div>
          <nav class="navlinks">
            <a href="index.html" class="${aktif === 'dashboard' ? 'active' : ''}"><span><span class="nav-idx">01</span>Dashboard</span></a>
            <a href="analysis.html" class="${aktif === 'analysis' ? 'active' : ''}"><span><span class="nav-idx">02</span>Analysis</span></a>
            <a href="eksplorasi.html" class="${aktif === 'eksplorasi' ? 'active' : ''}"><span><span class="nav-idx">03</span>Eksplorasi</span></a>
            <a href="${olapLink('waktu')}" target="_blank" rel="noopener"><span><span class="nav-idx">04</span>OLAP View</span><span>&#8599;</span></a>
          </nav>
        </div>
      </div>
      <div class="sidenav-foot">
        <div>
          <div class="nav-label" style="padding:0 2px;margin-bottom:6px;">Tampilan</div>
          <div class="theme-switch" role="group" aria-label="Pilih mode tampilan">
            <button type="button" class="theme-btn ${curTheme === 'dark' ? 'active' : ''}" data-theme-choice="dark">Gelap</button>
            <button type="button" class="theme-btn ${curTheme === 'light' ? 'active' : ''}" data-theme-choice="light">Terang</button>
          </div>
        </div>
        <div class="sidenav-meta">DB: adn_kl4-v2<br>4 Dimensi Murni OLTP</div>
      </div>
    </aside>`;

  document.querySelectorAll('.theme-btn').forEach(btn => {
    btn.addEventListener('click', () => applyTheme(btn.dataset.themeChoice, true));
  });
}

function gambar(id, type, data, extraOptions = {}) {
  const ctx = document.getElementById(id);
  if (!ctx) return;
  const opts = { responsive: true, maintainAspectRatio: false, ...extraOptions };
  if (charts[id]) {
    charts[id].data = data;
    charts[id].options = opts;
    charts[id].update();
    return;
  }
  charts[id] = new Chart(ctx, { type, data, options: opts });
}

function tampilkanError(el, err) {
  el.hidden = false;
  el.textContent = 'Gagal memuat data: ' + err.message;
}
