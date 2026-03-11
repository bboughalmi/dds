<?php
// ════════════════════════════════════════
// DDS — Inspecteur Dashboard
// ════════════════════════════════════════
require_once 'auth.php';
requireRole(['inspecteur', 'admin']);

$user     = sessionUser();
$initials = userInitials();
$roleLbl  = roleLabel();
$userId   = (int)$user['id'];
$userName = htmlspecialchars($user['name']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DDS — Espace Inspecteur</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="dds-stock.css">
<style>
  .sb-footer { padding: 16px 18px; border-top: 1px solid rgba(255,255,255,0.08); }
  .sb-user   { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
  .sb-uname  { font-size: 13px; font-weight: 600; color: #e2e8f0; }
  .sb-urole  { font-size: 11px; color: rgba(255,255,255,0.45); margin-top: 1px; }
  .btn-logout {
    width: 100%;
    padding: 9px 14px;
    background: rgba(239,68,68,0.12);
    color: #f87171;
    border: 1.5px solid rgba(239,68,68,0.25);
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
  }
  .btn-logout:hover { background: rgba(239,68,68,0.22); border-color: rgba(239,68,68,0.45); }

  /* Doctor grid */
  .insp-doc-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 16px;
    padding: 20px 0;
  }
  .insp-doc-card {
    background: #fff;
    border: 1.5px solid var(--gray-200);
    border-radius: 16px;
    padding: 20px;
    cursor: pointer;
    transition: border-color 0.2s, box-shadow 0.2s, transform 0.15s;
  }
  .insp-doc-card:hover {
    border-color: var(--blue);
    box-shadow: 0 6px 24px rgba(30,95,168,0.12);
    transform: translateY(-2px);
  }
  .insp-doc-head { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
  .insp-doc-avatar {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #0B1F3A, #1E5FA8);
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
  }
  .insp-doc-name { font-size: 14px; font-weight: 700; color: var(--gray-900); }
  .insp-doc-loc  { font-size: 12px; color: var(--gray-400); margin-top: 2px; }

  /* Offer progress bar mini */
  .offer-mini { margin-top: 12px; }
  .offer-mini-row { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
  .offer-mini-label { font-size: 11px; color: var(--gray-600); flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .offer-mini-bar { flex: 1; height: 5px; background: var(--gray-200); border-radius: 4px; overflow: hidden; }
  .offer-mini-fill { height: 100%; border-radius: 4px; transition: width 0.4s; }
  .offer-mini-count { font-size: 11px; font-weight: 700; color: var(--gray-600); white-space: nowrap; }

  /* Rapport table status chips */
  .statut-positif { background: #dcfce7; color: #166534; }
  .statut-neutre  { background: #f0f9ff; color: #0369a1; }
  .statut-negatif { background: #fef2f2; color: #dc2626; }

  /* Modal detail sections */
  .detail-section { margin-bottom: 22px; }
  .detail-section-title {
    font-size: 12px; font-weight: 700; color: var(--gray-500);
    text-transform: uppercase; letter-spacing: 0.05em;
    margin-bottom: 10px; padding-bottom: 6px;
    border-bottom: 1px solid var(--gray-100);
  }
  .offer-detail-row { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--gray-100); }
  .offer-detail-row:last-child { border-bottom: none; }
  .offer-bar { flex: 1; height: 6px; background: var(--gray-200); border-radius: 4px; overflow: hidden; margin-top: 4px; }
  .offer-bar-fill { height: 100%; border-radius: 4px; }

  /* Checkbox grid for rapport */
  .prod-checkbox-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; max-height: 220px; overflow-y: auto; padding: 2px; }
  .prod-checkbox-item {
    display: flex; align-items: center; gap: 8px;
    padding: 8px 12px; border: 1.5px solid var(--gray-200);
    border-radius: 9px; cursor: pointer; transition: border-color 0.15s, background 0.15s;
    font-size: 12px; font-weight: 500;
  }
  .prod-checkbox-item:hover { border-color: var(--blue); background: var(--blue-light); }
  .prod-checkbox-item input[type=checkbox] { accent-color: var(--blue); width: 15px; height: 15px; }

  .rapport-hist-row {
    padding: 12px 18px; border-bottom: 1px solid var(--gray-100);
    display: flex; align-items: flex-start; gap: 14px;
  }
  .rapport-hist-row:last-child { border-bottom: none; }
  .statut-dot {
    width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; margin-top: 4px;
  }
  .dot-positif { background: #22c55e; }
  .dot-neutre  { background: #3b82f6; }
  .dot-negatif { background: #ef4444; }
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
        <div class="sb-tagline">Espace Inspecteur</div>
      </div>
    </div>
  </div>
  <nav class="sb-nav">
    <div class="sb-section">Principal</div>
    <button class="nav-btn active" onclick="goPage('dashboard',this)"><span class="ico">📊</span>Dashboard</button>
    <button class="nav-btn" onclick="goPage('doctors',this)"><span class="ico">🦷</span>Mes Docteurs</button>
    <div class="sb-section">Activité</div>
    <button class="nav-btn" onclick="goPage('rapports',this)"><span class="ico">📝</span>Mes Rapports</button>
    <button class="nav-btn" onclick="goPage('visites',this)"><span class="ico">📅</span>Mes Visites</button>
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

<!-- MAIN CONTENT -->
<main class="main">

<!-- ══════════ DASHBOARD ══════════ -->
<div id="page-dashboard">
  <div class="topbar">
    <div>
      <div class="page-title">Tableau de Bord</div>
      <div class="page-sub">Bonjour, <?= $userName ?></div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openRapportModal()">📝 Nouveau Rapport</button>
    </div>
  </div>

  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon blue">🦷</div><span class="chip chip-blue">Actifs</span></div>
      <div class="kpi-val" id="kpi-docs">—</div>
      <div class="kpi-lbl">Docteurs enregistrés</div>
    </div>
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon green">📝</div><span class="chip chip-green">Ce mois</span></div>
      <div class="kpi-val" id="kpi-rapports-month">—</div>
      <div class="kpi-lbl">Rapports ce mois-ci</div>
    </div>
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon amber">📋</div><span class="chip chip-amber">Total</span></div>
      <div class="kpi-val" id="kpi-rapports-total">—</div>
      <div class="kpi-lbl">Rapports au total</div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">🦷 Docteurs — État des Offres</div>
      <button class="btn btn-ghost btn-sm" onclick="goPage('doctors', document.querySelectorAll('.nav-btn')[1])">Voir tout →</button>
    </div>
    <div id="dash-docs-list"></div>
  </div>
</div>

<!-- ══════════ DOCTORS ══════════ -->
<div id="page-doctors" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Mes Docteurs</div><div class="page-sub">Liste des clients DDS</div></div>
    <div class="topbar-right">
      <div class="srch" style="width:260px;"><span class="srch-ico">🔍</span><input type="text" placeholder="Rechercher..." id="doc-search" oninput="filterDoctors()"></div>
    </div>
  </div>
  <div class="insp-doc-grid" id="doctors-grid"></div>
</div>

<!-- ══════════ VISITES ASSIGNÉES ══════════ -->
<div id="page-visites" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Mes Visites Assignées</div><div class="page-sub">Visites planifiées par l'administration</div></div>
  </div>
  <div class="panel">
    <table>
      <thead>
        <tr><th>Date Prévue</th><th>Dentiste</th><th>Statut</th><th>Notes Admin</th><th>Actions</th></tr>
      </thead>
      <tbody id="visites-insp-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ RAPPORTS ══════════ -->
<div id="page-rapports" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Mes Rapports de Visite</div><div class="page-sub">Toutes vos visites enregistrées</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openRapportModal()">📝 Nouveau Rapport</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead>
        <tr>
          <th>Date</th><th>Docteur</th><th>Statut</th><th>Produits discutés</th><th>Notes</th>
        </tr>
      </thead>
      <tbody id="rapports-table"></tbody>
    </table>
  </div>
</div>

</main>

<!-- ══ MODAL: DOCTOR DETAIL ══ -->
<div class="backdrop" id="modal-doc-detail">
  <div class="modal modal-xl">
    <div class="modal-head">
      <div>
        <div class="modal-title" id="ddd-title">Dr.</div>
        <div style="font-size:12px;color:var(--gray-400);margin-top:3px;" id="ddd-sub"></div>
      </div>
      <button class="modal-x" onclick="closeM('modal-doc-detail')">✕</button>
    </div>
    <div class="tabs" style="margin-bottom:16px;">
      <button class="tab active" onclick="docDetailTab('offer',this)">🎁 Offres Restantes</button>
      <button class="tab" onclick="docDetailTab('visits',this)">📋 Historique Visites</button>
    </div>
    <div id="ddd-offer-section"></div>
    <div id="ddd-visits-section" style="display:none;"></div>
    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-doc-detail')">Fermer</button>
      <button class="btn btn-primary" onclick="closeM('modal-doc-detail');openRapportModalForDoc()">📝 Écrire un Rapport</button>
    </div>
  </div>
</div>

<!-- ══ MODAL: NOUVEAU RAPPORT ══ -->
<div class="backdrop" id="modal-rapport">
  <div class="modal">
    <div class="modal-head">
      <div class="modal-title">📝 Nouveau Rapport de Visite</div>
      <button class="modal-x" onclick="closeM('modal-rapport')">✕</button>
    </div>
    <div class="fgrid" style="grid-template-columns:1fr 1fr;">
      <div class="fg">
        <div class="flabel">Docteur *</div>
        <select class="finput" id="rp-doc">
          <option value="">— Sélectionner —</option>
        </select>
      </div>
      <div class="fg">
        <div class="flabel">Date de visite *</div>
        <input class="finput" type="date" id="rp-date">
      </div>
      <div class="fg full">
        <div class="flabel">Statut de la visite</div>
        <select class="finput" id="rp-statut">
          <option value="positif">✅ Positif</option>
          <option value="neutre" selected>➡️ Neutre</option>
          <option value="negatif">❌ Négatif</option>
        </select>
      </div>
      <div class="fg full">
        <div class="flabel">Notes / Observations</div>
        <textarea class="finput" id="rp-notes" rows="3" style="resize:vertical;" placeholder="Décrivez le déroulement de la visite..."></textarea>
      </div>
      <div class="fg full">
        <div class="flabel">Produits discutés</div>
        <div class="prod-checkbox-grid" id="rp-products"></div>
      </div>
    </div>
    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-rapport')">Annuler</button>
      <button class="btn btn-primary" onclick="saveRapport()">💾 Enregistrer</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"><span id="toast-ico">✅</span><span id="toast-msg">OK</span></div>

<script>
const API_URL = 'api.php';
const CURRENT_USER_ID = <?= $userId ?>;

let doctors  = [];
let products = [];
let rapports = [];
let selectedDocForRapport = null;

// ── API ──────────────────────────────────
async function api(action, data = null) {
  const opts = data
    ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) }
    : { method: 'GET' };
  const res = await fetch(`${API_URL}?action=${action}`, opts);
  if (res.status === 401) { window.location.href = 'login.php'; return null; }
  if (!res.ok) throw new Error(`Erreur serveur: ${res.status}`);
  return res.json();
}

// ── Navigation ───────────────────────────
function goPage(page, btn) {
  document.querySelectorAll('[id^=page-]').forEach(el => el.style.display = 'none');
  document.getElementById('page-' + page).style.display = 'block';
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const renders = {
    dashboard: renderDashboard,
    doctors:   renderDoctors,
    rapports:  renderRapports,
  };
  if (renders[page]) renders[page]();
}

// ── Dashboard ────────────────────────────
function renderDashboard() {
  document.getElementById('kpi-docs').textContent = doctors.length;
  document.getElementById('kpi-rapports-total').textContent = rapports.length;

  const now       = new Date();
  const thisMonth = rapports.filter(r => {
    const d = new Date(r.visit_date);
    return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
  });
  document.getElementById('kpi-rapports-month').textContent = thisMonth.length;

  const list = document.getElementById('dash-docs-list');
  if (!doctors.length) {
    list.innerHTML = '<div style="text-align:center;padding:40px;color:var(--gray-400);">Aucun docteur enregistré</div>';
    return;
  }
  list.innerHTML = doctors.slice(0, 8).map(d => {
    const hasOffer = d.offer && d.offer.length > 0;
    const totalRem = hasOffer ? d.offer.reduce((s, o) => s + o.remaining, 0) : 0;
    const totalQty = hasOffer ? d.offer.reduce((s, o) => s + o.qty, 0) : 0;
    const pct      = totalQty > 0 ? Math.round((totalRem / totalQty) * 100) : 0;
    return `<div style="display:flex;align-items:center;gap:14px;padding:12px 18px;border-bottom:1px solid var(--gray-100);cursor:pointer;" onclick="openDocDetail(${d.id})">
      <div class="insp-doc-avatar" style="width:38px;height:38px;font-size:13px;">${d.fn[0]}${d.ln[0]}</div>
      <div style="flex:1;">
        <div style="font-size:13px;font-weight:600;">Dr. ${d.fn} ${d.ln}</div>
        <div style="font-size:11px;color:var(--gray-400);">${d.city} · ${d.clinic || '—'}</div>
        ${hasOffer ? `<div style="margin-top:6px;display:flex;align-items:center;gap:8px;">
          <div style="flex:1;height:4px;background:var(--gray-200);border-radius:4px;overflow:hidden;">
            <div style="width:${pct}%;height:100%;background:${pct > 30 ? 'var(--green)' : pct > 0 ? 'var(--amber)' : 'var(--red)'};border-radius:4px;"></div>
          </div>
          <span style="font-size:11px;font-weight:700;color:var(--gray-600);">${totalRem}/${totalQty} restants</span>
        </div>` : '<div style="font-size:11px;color:var(--gray-400);margin-top:4px;">Pas d\'offre</div>'}
      </div>
      <span style="font-size:11px;color:var(--blue);font-weight:600;">Voir →</span>
    </div>`;
  }).join('');
}

// ── Doctors ──────────────────────────────
function renderDoctors(list) {
  const data = list || doctors;
  const grid = document.getElementById('doctors-grid');
  if (!data.length) {
    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:60px;color:var(--gray-400);">
      <div style="font-size:48px;margin-bottom:12px;">🦷</div>
      <div style="font-size:16px;font-weight:600;">Aucun docteur trouvé</div>
    </div>`;
    return;
  }
  grid.innerHTML = data.map(d => {
    const offerItems = d.offer || [];
    const top3 = offerItems.slice(0, 3);
    return `<div class="insp-doc-card" onclick="openDocDetail(${d.id})">
      <div class="insp-doc-head">
        <div class="insp-doc-avatar">${d.fn[0]}${d.ln[0]}</div>
        <div>
          <div class="insp-doc-name">Dr. ${d.fn} ${d.ln}</div>
          <div class="insp-doc-loc">📍 ${d.city} · ${d.clinic || '—'}</div>
        </div>
      </div>
      <div style="font-size:11px;color:var(--gray-400);margin-bottom:8px;">📞 ${d.tel || '—'}</div>
      ${top3.length ? `<div class="offer-mini">${top3.map(o => {
        const p    = products.find(x => x.id === o.prodId);
        const pct  = o.qty > 0 ? Math.round((o.remaining / o.qty) * 100) : 0;
        const col  = o.remaining > 0 ? (pct > 30 ? '#22c55e' : '#f59e0b') : '#ef4444';
        return `<div class="offer-mini-row">
          <div class="offer-mini-label" title="${p?.name || 'Produit'}">${p?.name || 'Produit'}</div>
          <div class="offer-mini-bar"><div class="offer-mini-fill" style="width:${pct}%;background:${col};"></div></div>
          <div class="offer-mini-count">${o.remaining}/${o.qty}</div>
        </div>`;
      }).join('')}${offerItems.length > 3 ? `<div style="font-size:11px;color:var(--gray-400);text-align:right;">+${offerItems.length-3} autres...</div>` : ''}</div>`
      : '<div style="font-size:12px;color:var(--gray-400);">Pas d\'offre active</div>'}
    </div>`;
  }).join('');
}

function filterDoctors() {
  const q = document.getElementById('doc-search').value.toLowerCase();
  const filtered = doctors.filter(d =>
    `${d.fn} ${d.ln} ${d.city} ${d.clinic}`.toLowerCase().includes(q)
  );
  renderDoctors(filtered);
}

// ── Doctor Detail Modal ──────────────────
function openDocDetail(id) {
  selectedDocForRapport = id;
  const d = doctors.find(x => x.id === id);
  document.getElementById('ddd-title').textContent = `Dr. ${d.fn} ${d.ln}`;
  document.getElementById('ddd-sub').textContent   = `${d.clinic || ''} · ${d.city} · ${d.tel || ''}`;

  // Offer section
  const offerSection = document.getElementById('ddd-offer-section');
  if (!d.offer || !d.offer.length) {
    offerSection.innerHTML = '<div style="text-align:center;padding:30px;color:var(--gray-400);">Ce docteur n\'a pas d\'offre spéciale.</div>';
  } else {
    offerSection.innerHTML = `
      <div class="detail-section">
        <div class="detail-section-title">Offres produits</div>
        ${d.offer.map(o => {
          const p   = products.find(x => x.id === o.prodId);
          const pct = o.qty > 0 ? Math.round((o.remaining / o.qty) * 100) : 0;
          const col = o.remaining > 0 ? (pct > 30 ? '#22c55e' : '#f59e0b') : '#ef4444';
          return `<div class="offer-detail-row">
            <div style="flex:1;">
              <div style="font-size:13px;font-weight:600;">${p?.name || 'Produit #' + o.prodId}</div>
              <div style="font-size:11px;color:var(--gray-400);margin-top:3px;">
                Offre: ${o.qty} unités · Restant: <strong style="color:${col};">${o.remaining}</strong>
              </div>
              <div class="offer-bar" style="margin-top:6px;">
                <div class="offer-bar-fill" style="width:${pct}%;background:${col};"></div>
              </div>
            </div>
            <div style="text-align:right;min-width:80px;">
              <span class="chip ${pct === 0 ? 'chip-red' : pct <= 30 ? 'chip-amber' : 'chip-green'}" style="font-size:12px;">${pct}%</span>
            </div>
          </div>`;
        }).join('')}
      </div>`;
  }

  // Visits section
  renderDocVisits(d);
  docDetailTab('offer', document.querySelector('#modal-doc-detail .tab'));
  openM('modal-doc-detail');
}

function renderDocVisits(d) {
  const docRapports = rapports.filter(r => r.doc_id == d.id);
  const section = document.getElementById('ddd-visits-section');
  if (!docRapports.length) {
    section.innerHTML = '<div style="text-align:center;padding:30px;color:var(--gray-400);">Aucune visite enregistrée pour ce docteur.</div>';
    return;
  }
  section.innerHTML = docRapports.map(r => {
    const prods = r.products_json ? JSON.parse(r.products_json) : [];
    return `<div class="rapport-hist-row">
      <div class="statut-dot dot-${r.statut}"></div>
      <div style="flex:1;">
        <div style="font-size:13px;font-weight:600;">${r.visit_date} — <span style="text-transform:capitalize;">${r.statut}</span></div>
        ${r.notes ? `<div style="font-size:12px;color:var(--gray-600);margin-top:3px;">${r.notes}</div>` : ''}
        ${prods.length ? `<div style="font-size:11px;color:var(--gray-400);margin-top:4px;">Produits: ${prods.map(p => p.name).join(', ')}</div>` : ''}
      </div>
      <div style="font-size:11px;color:var(--gray-400);">${r.user_name || ''}</div>
    </div>`;
  }).join('');
}

function docDetailTab(tab, btn) {
  document.querySelectorAll('#modal-doc-detail .tab').forEach(t => t.classList.remove('active'));
  if (btn) btn.classList.add('active');
  document.getElementById('ddd-offer-section').style.display  = tab === 'offer'  ? 'block' : 'none';
  document.getElementById('ddd-visits-section').style.display = tab === 'visits' ? 'block' : 'none';
}

// ── Rapports ─────────────────────────────
function renderRapports() {
  const tbody = document.getElementById('rapports-table');
  if (!rapports.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun rapport enregistré</td></tr>';
    return;
  }
  tbody.innerHTML = rapports.map(r => {
    const prods = r.products_json ? JSON.parse(r.products_json) : [];
    const statLabelMap = { positif: 'Positif', neutre: 'Neutre', negatif: 'Négatif' };
    return `<tr>
      <td style="white-space:nowrap;font-weight:600;">${r.visit_date}</td>
      <td style="font-weight:600;">${r.doc_name || '—'}</td>
      <td><span class="chip statut-${r.statut}">${statLabelMap[r.statut] || r.statut}</span></td>
      <td style="font-size:12px;color:var(--gray-600);">${prods.length ? prods.map(p => p.name).join(', ') : '—'}</td>
      <td style="font-size:12px;color:var(--gray-600);max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${r.notes || '—'}</td>
    </tr>`;
  }).join('');
}

// ── Rapport Modal ────────────────────────
function openRapportModal(presetDocId) {
  // Set today's date
  const today = new Date().toISOString().slice(0, 10);
  document.getElementById('rp-date').value   = today;
  document.getElementById('rp-notes').value  = '';
  document.getElementById('rp-statut').value = 'neutre';

  // Populate doctor dropdown
  const sel = document.getElementById('rp-doc');
  sel.innerHTML = '<option value="">— Sélectionner un docteur —</option>'
    + doctors.map(d => `<option value="${d.id}">${'Dr. ' + d.fn + ' ' + d.ln} · ${d.city}</option>`).join('');
  if (presetDocId) sel.value = presetDocId;

  // Populate product checkboxes
  document.getElementById('rp-products').innerHTML = products.map(p =>
    `<label class="prod-checkbox-item">
      <input type="checkbox" name="rp-prod" value="${p.id}" data-name="${p.name}">
      <span>${p.name}</span>
    </label>`
  ).join('');

  openM('modal-rapport');
}

function openRapportModalForDoc() {
  openRapportModal(selectedDocForRapport);
}

async function saveRapport() {
  const docId   = parseInt(document.getElementById('rp-doc').value);
  const date    = document.getElementById('rp-date').value;
  const statut  = document.getElementById('rp-statut').value;
  const notes   = document.getElementById('rp-notes').value.trim();

  if (!docId || !date) { showToast('⚠️ Docteur et date requis', 'error'); return; }

  const doc = doctors.find(d => d.id === docId);
  const checkedProducts = Array.from(document.querySelectorAll('#rp-products input[type=checkbox]:checked'))
    .map(cb => ({ id: parseInt(cb.value), name: cb.dataset.name }));

  try {
    const result = await api('save_rapport', {
      docId,
      docName:   doc ? `Dr. ${doc.fn} ${doc.ln}` : '',
      visitDate: date,
      statut,
      notes,
      products:  checkedProducts,
    });
    if (!result) return;
    if (result.success) {
      rapports.unshift({
        id:           result.id,
        user_id:      CURRENT_USER_ID,
        user_name:    '<?= $userName ?>',
        doc_id:       docId,
        doc_name:     doc ? `Dr. ${doc.fn} ${doc.ln}` : '',
        visit_date:   date,
        statut,
        notes,
        products_json: JSON.stringify(checkedProducts),
      });
      closeM('modal-rapport');
      renderDashboard();
      showToast('📝 Rapport enregistré!', 'success');
    } else {
      showToast('❌ Erreur: ' + (result.error || 'Inconnue'), 'error');
    }
  } catch(e) {
    showToast('❌ Erreur sauvegarde rapport', 'error');
  }
}

// ── Utils ────────────────────────────────
function openM(id)  { document.getElementById(id).classList.add('open');    }
function closeM(id) { document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('.backdrop').forEach(el => {
  el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); });
});

let toastT;
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  document.getElementById('toast-ico').textContent = type === 'error' ? '❌' : '✅';
  document.getElementById('toast-msg').textContent = msg;
  t.classList.add('show');
  clearTimeout(toastT);
  toastT = setTimeout(() => t.classList.remove('show'), 3000);
}

async function logout() {
  try { await fetch('api.php?action=logout', { method: 'POST' }); } catch(e) {}
  window.location.href = 'login.php';
}

// ── Visites Assignées ─────────────────────
let visites = [];

function visiteBadge(statut) {
  if (statut === 'effectuee') return '<span style="background:#dcfce7;color:#166534;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;">✅ Effectuée</span>';
  if (statut === 'annulee')   return '<span style="background:#fef2f2;color:#dc2626;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;">❌ Annulée</span>';
  return '<span style="background:#dbeafe;color:#1e40af;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;">📅 Planifiée</span>';
}

function renderVisitesInsp() {
  const tbody = document.getElementById('visites-insp-table');
  if (!visites.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune visite assignée</td></tr>';
    return;
  }
  tbody.innerHTML = visites.map(v => `
    <tr>
      <td style="font-weight:700;">${v.date_prevue || '—'}</td>
      <td>${v.doc_nom || '—'}</td>
      <td>${visiteBadge(v.statut)}</td>
      <td style="font-size:12px;color:var(--gray-600);max-width:200px;">${v.notes_admin || '—'}</td>
      <td>
        ${v.statut === 'planifiee' ? `<button class="btn btn-primary btn-xs" onclick="startRapportForVisite(${v.doc_id},'${v.doc_nom}',${v.id})">📝 Rapport</button>` : ''}
      </td>
    </tr>`).join('');
}

function startRapportForVisite(docId, docNom, visiteId) {
  // Pre-fill rapport modal with this doctor
  openRapportModal();
  setTimeout(() => {
    const sel = document.getElementById('rp-doctor');
    if (sel) sel.value = docId;
    // Store visite ID to mark as done after save
    document.getElementById('rp-doctor').dataset.visiteId = visiteId;
  }, 100);
}

// ── goPage extension ──────────────────────
const _origGoPageInsp = goPage;
goPage = function(page, btn) {
  _origGoPageInsp(page, btn);
  if (page === 'visites') renderVisitesInsp();
};

// ── Init ─────────────────────────────────
async function init() {
  try {
    const [docs, prods, raps, vis] = await Promise.all([
      api('get_doctors'),
      api('get_products'),
      api('get_rapports'),
      api('get_visites'),
    ]);
    if (!docs || !prods || !raps) return;
    doctors  = docs.map(d => ({ ...d, id: +d.id }));
    products = prods.map(p => ({ ...p, id: +p.id }));
    rapports = raps;
    visites  = vis || [];
    renderDashboard();
    // Show visite count badge if any planifiée
    const pending = visites.filter(v => v.statut === 'planifiee').length;
    if (pending > 0) showToast(`📅 ${pending} visite(s) planifiée(s) vous attendent`, 'info');
  } catch(e) {
    console.error(e);
    showToast('❌ Erreur connexion base de données', 'error');
  }
}

init();
</script>
</body>
</html>
