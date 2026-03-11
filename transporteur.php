<?php
// ════════════════════════════════════════
// DDS — Transporteur Dashboard
// ════════════════════════════════════════
require_once 'auth.php';
requireRole(['transporteur', 'admin']);

$user     = sessionUser();
$initials = userInitials();
$roleLbl  = roleLabel();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DDS — Espace Transporteur</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="dds-stock.css">
<style>
  .sb-footer { padding: 16px 18px; border-top: 1px solid rgba(255,255,255,0.08); }
  .sb-user   { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
  .sb-uname  { font-size: 13px; font-weight: 600; color: #e2e8f0; }
  .sb-urole  { font-size: 11px; color: rgba(255,255,255,0.45); margin-top: 1px; }
  .btn-logout {
    width: 100%; padding: 9px 14px;
    background: rgba(239,68,68,0.12); color: #f87171;
    border: 1.5px solid rgba(239,68,68,0.25); border-radius: 9px;
    font-size: 12px; font-weight: 600; font-family: inherit; cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
    display: flex; align-items: center; justify-content: center; gap: 6px;
  }
  .btn-logout:hover { background: rgba(239,68,68,0.22); border-color: rgba(239,68,68,0.45); }

  /* Status badges */
  .liv-encours { background: #dbeafe; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; }
  .liv-livre   { background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; }
  .liv-retour  { background: #fef2f2; color: #dc2626; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; }

  /* Type badge */
  .type-dispatch  { background: #ede9fe; color: #6d28d9; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
  .type-reception { background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }

  /* KPI compact */
  .kpi-trans { display: grid; grid-template-columns: repeat(3,1fr); gap: 14px; margin-bottom: 24px; }
  .kpi-trans-card { background: #fff; border-radius: 14px; padding: 20px 18px; box-shadow: 0 1px 8px rgba(11,31,58,.07); border: 1.5px solid #e2e8f0; text-align: center; }
  .kpi-trans-val  { font-size: 28px; font-weight: 800; letter-spacing: -1px; }
  .kpi-trans-lbl  { font-size: 11.5px; color: #94a3b8; margin-top: 4px; font-weight: 500; }

  /* Not linked banner */
  .not-linked-banner {
    background: #fef3c7; border: 1.5px solid #fbbf24; border-radius: 14px;
    padding: 20px 24px; margin-bottom: 24px; display: flex; align-items: center; gap: 14px;
  }
  .not-linked-ico { font-size: 28px; }
  .not-linked-title { font-size: 14px; font-weight: 700; color: #92400e; }
  .not-linked-sub   { font-size: 12.5px; color: #b45309; margin-top: 2px; }

  /* Update status row */
  .update-bar { display: flex; gap: 6px; flex-wrap: wrap; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sb">
  <div class="sb-logo">
    <div class="sb-logo-row">
      <div class="sb-logo-icon">DDS</div>
      <div>
        <div class="sb-brand">DDS Company</div>
        <div class="sb-tagline">Espace Transporteur</div>
      </div>
    </div>
  </div>
  <nav class="sb-nav">
    <div class="sb-section">Principal</div>
    <button class="nav-btn active" onclick="goPage('dashboard',this)"><span class="ico">📊</span>Dashboard</button>
    <div class="sb-section">Livraisons</div>
    <button class="nav-btn" onclick="goPage('livraisons',this)"><span class="ico">🚚</span>Mes Livraisons<span class="nav-badge" id="badge-encours" style="display:none;"></span></button>
  </nav>
  <div class="sb-footer">
    <div class="sb-user">
      <div class="sb-avatar"><?= htmlspecialchars($initials) ?></div>
      <div>
        <div class="sb-uname"><?= htmlspecialchars($user['name']) ?></div>
        <div class="sb-urole"><?= htmlspecialchars($roleLbl) ?></div>
      </div>
    </div>
    <button class="btn-logout" onclick="logout()">
      <span>⏻</span> Déconnexion
    </button>
  </div>
</aside>

<!-- MAIN -->
<main class="main">

<!-- ══════════ DASHBOARD ══════════ -->
<div id="page-dashboard">
  <div class="topbar">
    <div>
      <div class="page-title">Tableau de Bord</div>
      <div class="page-sub">Bienvenue, <?= htmlspecialchars($user['name']) ?></div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="goPage('livraisons',document.querySelector('[onclick*=livraisons]'))">🚚 Mes Livraisons</button>
    </div>
  </div>

  <div id="not-linked-banner" style="display:none;">
    <div class="not-linked-banner">
      <div class="not-linked-ico">⚠️</div>
      <div>
        <div class="not-linked-title">Compte non lié à un profil transporteur</div>
        <div class="not-linked-sub">Demandez à l'administrateur de lier votre compte à un profil transporteur dans la section Transporteurs.</div>
      </div>
    </div>
  </div>

  <div class="kpi-trans">
    <div class="kpi-trans-card">
      <div class="kpi-trans-val" id="kpi-encours" style="color:#1d4ed8;">0</div>
      <div class="kpi-trans-lbl">🔄 En cours</div>
    </div>
    <div class="kpi-trans-card">
      <div class="kpi-trans-val" id="kpi-livre" style="color:#166534;">0</div>
      <div class="kpi-trans-lbl">✅ Livrées</div>
    </div>
    <div class="kpi-trans-card">
      <div class="kpi-trans-val" id="kpi-retour" style="color:#dc2626;">0</div>
      <div class="kpi-trans-lbl">↩️ Retournées</div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">🚚 Livraisons en cours</div>
      <button class="btn btn-ghost btn-sm" onclick="refreshData()">🔄 Actualiser</button>
    </div>
    <table>
      <thead><tr><th>Type</th><th>Référence</th><th>Statut</th><th>Date</th><th>Action</th></tr></thead>
      <tbody id="dash-livraisons"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ LIVRAISONS ══════════ -->
<div id="page-livraisons" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Mes Livraisons</div><div class="page-sub">Toutes vos livraisons assignées</div></div>
    <div class="topbar-right">
      <button class="btn btn-ghost" onclick="refreshData()">🔄 Actualiser</button>
    </div>
  </div>
  <div class="panel">
    <div class="filter-tabs" style="display:flex;gap:4px;padding:12px 22px;border-bottom:1px solid var(--gray-100);">
      <button class="ftab active" onclick="filterLiv('all',this)" style="padding:6px 14px;font-size:12.5px;font-weight:600;border-radius:8px;cursor:pointer;border:1.5px solid var(--gray-200);background:var(--white);color:var(--gray-600);font-family:inherit;transition:all .18s;">Toutes</button>
      <button class="ftab" onclick="filterLiv('en_cours',this)" style="padding:6px 14px;font-size:12.5px;font-weight:600;border-radius:8px;cursor:pointer;border:1.5px solid var(--gray-200);background:var(--white);color:var(--gray-600);font-family:inherit;transition:all .18s;">🔄 En cours</button>
      <button class="ftab" onclick="filterLiv('livre',this)" style="padding:6px 14px;font-size:12.5px;font-weight:600;border-radius:8px;cursor:pointer;border:1.5px solid var(--gray-200);background:var(--white);color:var(--gray-600);font-family:inherit;transition:all .18s;">✅ Livrées</button>
      <button class="ftab" onclick="filterLiv('retourne',this)" style="padding:6px 14px;font-size:12.5px;font-weight:600;border-radius:8px;cursor:pointer;border:1.5px solid var(--gray-200);background:var(--white);color:var(--gray-600);font-family:inherit;transition:all .18s;">↩️ Retournées</button>
    </div>
    <table>
      <thead>
        <tr>
          <th>Type</th><th>Référence</th><th>Statut</th><th>Date</th><th>Notes</th><th>Actions</th>
        </tr>
      </thead>
      <tbody id="livraisons-table"></tbody>
    </table>
  </div>
</div>

</main>

<!-- ══ MODAL: UPDATE STATUT ══ -->
<div class="backdrop" id="modal-statut">
  <div class="modal modal-sm">
    <div class="modal-head">
      <div class="modal-title">🚚 Mettre à jour la livraison</div>
      <button class="modal-x" onclick="closeM('modal-statut')">✕</button>
    </div>
    <div class="fgrid" style="grid-template-columns:1fr;">
      <div class="fg">
        <div class="flabel">Référence</div>
        <div id="statut-ref" style="font-weight:700;font-size:14px;color:var(--blue);padding:8px 0;"></div>
      </div>
      <div class="fg">
        <div class="flabel">Nouveau statut *</div>
        <select class="finput" id="statut-val">
          <option value="en_cours">🔄 En cours</option>
          <option value="livre">✅ Livré</option>
          <option value="retourne">↩️ Retourné</option>
        </select>
      </div>
      <div class="fg">
        <div class="flabel">Notes (optionnel)</div>
        <textarea class="finput" id="statut-notes" rows="3" placeholder="Ex: Livré au cabinet, signé par..."></textarea>
      </div>
    </div>
    <input type="hidden" id="statut-liv-id">
    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-statut')">Annuler</button>
      <button class="btn btn-primary" onclick="updateStatut()">💾 Enregistrer</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"><span id="toast-ico">✅</span><span id="toast-msg">OK</span></div>

<script>
// ════════════════════════════════════════
// API
// ════════════════════════════════════════
const API_URL = 'api.php';

async function api(action, data = null) {
  const opts = data
    ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) }
    : { method: 'GET' };
  const res = await fetch(`${API_URL}?action=${action}`, opts);
  if (res.status === 401) { window.location.href = 'login.php'; return null; }
  if (!res.ok) throw new Error(`Erreur serveur: ${res.status}`);
  return res.json();
}

async function logout() {
  try { await fetch('api.php?action=logout', { method: 'POST' }); } catch(e) {}
  window.location.href = 'login.php';
}

// ════════════════════════════════════════
// STATE
// ════════════════════════════════════════
let livraisons  = [];
let livFilter   = 'all';
let notLinked   = false;

// ════════════════════════════════════════
// NAVIGATION
// ════════════════════════════════════════
function goPage(page, btn) {
  document.querySelectorAll('[id^=page-]').forEach(el => el.style.display = 'none');
  document.getElementById('page-' + page).style.display = 'block';
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  if (page === 'livraisons') renderLivraisons();
}

// ════════════════════════════════════════
// TOAST
// ════════════════════════════════════════
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  const ico = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  document.getElementById('toast-ico').textContent = ico[type] || '✅';
  document.getElementById('toast-msg').textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3000);
}

// ════════════════════════════════════════
// MODAL
// ════════════════════════════════════════
function openM(id)  { document.getElementById(id).classList.add('open'); }
function closeM(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.backdrop.open').forEach(m => m.classList.remove('open')); });

// ════════════════════════════════════════
// STATUS BADGES
// ════════════════════════════════════════
function statutBadge(statut) {
  if (statut === 'livre')    return '<span class="liv-livre">✅ Livré</span>';
  if (statut === 'retourne') return '<span class="liv-retour">↩️ Retourné</span>';
  return '<span class="liv-encours">🔄 En cours</span>';
}

function typeBadge(type) {
  if (type === 'reception') return '<span class="type-reception">📦 Réception</span>';
  return '<span class="type-dispatch">🚀 Dispatch</span>';
}

// ════════════════════════════════════════
// RENDER DASHBOARD
// ════════════════════════════════════════
function renderDashboard() {
  const encours  = livraisons.filter(l => l.statut === 'en_cours').length;
  const livre    = livraisons.filter(l => l.statut === 'livre').length;
  const retourne = livraisons.filter(l => l.statut === 'retourne').length;

  document.getElementById('kpi-encours').textContent = encours;
  document.getElementById('kpi-livre').textContent   = livre;
  document.getElementById('kpi-retour').textContent  = retourne;

  // Badge nav
  const badge = document.getElementById('badge-encours');
  if (encours > 0) { badge.textContent = encours; badge.style.display = 'inline-flex'; }
  else badge.style.display = 'none';

  // Dashboard livraisons en cours (top 10)
  const enCoursList = livraisons.filter(l => l.statut === 'en_cours').slice(0, 10);
  document.getElementById('dash-livraisons').innerHTML = enCoursList.length
    ? enCoursList.map(l => `<tr>
        <td>${typeBadge(l.type)}</td>
        <td style="font-weight:700;color:var(--blue);font-family:monospace;">${l.ref_id || '—'}</td>
        <td>${statutBadge(l.statut)}</td>
        <td style="font-size:12px;">${(l.created_at||'').substring(0,10)}</td>
        <td>
          <button class="btn btn-primary btn-xs" onclick="openStatutModal(${l.id},'${l.ref_id||''}','${l.statut}')">Mettre à jour</button>
        </td>
      </tr>`).join('')
    : '<tr><td colspan="5" style="text-align:center;padding:30px;color:var(--gray-400);">Aucune livraison en cours 🎉</td></tr>';
}

// ════════════════════════════════════════
// RENDER LIVRAISONS TABLE
// ════════════════════════════════════════
function renderLivraisons() {
  const list = livFilter === 'all' ? livraisons : livraisons.filter(l => l.statut === livFilter);
  document.getElementById('livraisons-table').innerHTML = list.length
    ? list.map(l => `<tr>
        <td>${typeBadge(l.type)}</td>
        <td style="font-weight:700;color:var(--blue);font-family:monospace;">${l.ref_id || '—'}</td>
        <td>${statutBadge(l.statut)}</td>
        <td style="font-size:12px;">${(l.created_at||'').substring(0,10)}</td>
        <td style="font-size:12px;color:var(--gray-600);max-width:180px;">${l.notes || '—'}</td>
        <td>
          <button class="btn btn-ghost btn-xs" onclick="openStatutModal(${l.id},'${l.ref_id||''}','${l.statut}')">✏️ Statut</button>
        </td>
      </tr>`).join('')
    : '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune livraison trouvée</td></tr>';
}

function filterLiv(f, btn) {
  livFilter = f;
  document.querySelectorAll('[onclick^=filterLiv]').forEach(b => {
    b.style.background = ''; b.style.color = ''; b.style.borderColor = '';
  });
  if (btn) { btn.style.background = 'var(--blue)'; btn.style.color = '#fff'; btn.style.borderColor = 'var(--blue)'; }
  renderLivraisons();
}

// ════════════════════════════════════════
// UPDATE STATUT
// ════════════════════════════════════════
function openStatutModal(id, ref, currentStatut) {
  document.getElementById('statut-liv-id').value = id;
  document.getElementById('statut-ref').textContent = ref || `#${id}`;
  document.getElementById('statut-val').value = currentStatut || 'en_cours';
  document.getElementById('statut-notes').value = '';
  openM('modal-statut');
}

async function updateStatut() {
  const id     = parseInt(document.getElementById('statut-liv-id').value);
  const statut = document.getElementById('statut-val').value;
  const notes  = document.getElementById('statut-notes').value;
  try {
    await api('update_livraison_statut', { id, statut, notes });
    const liv = livraisons.find(l => +l.id === id);
    if (liv) { liv.statut = statut; liv.notes = notes; }
    closeM('modal-statut');
    renderDashboard();
    renderLivraisons();
    const labels = { livre: '✅ Livré!', retourne: '↩️ Retourné', en_cours: '🔄 En cours' };
    showToast(labels[statut] || 'Statut mis à jour', 'success');
  } catch(e) {
    showToast('❌ Erreur mise à jour', 'error');
  }
}

// ════════════════════════════════════════
// REFRESH
// ════════════════════════════════════════
async function refreshData() {
  try {
    const res = await api('get_mes_livraisons');
    if (res) {
      if (res.not_linked) {
        document.getElementById('not-linked-banner').style.display = 'flex';
      } else {
        document.getElementById('not-linked-banner').style.display = 'none';
      }
      livraisons = res.livraisons || [];
      renderDashboard();
      renderLivraisons();
    }
  } catch(e) {
    showToast('❌ Erreur chargement', 'error');
  }
}

// ════════════════════════════════════════
// INIT
// ════════════════════════════════════════
refreshData();
</script>
</body>
</html>
