<?php
// ════════════════════════════════════════
// DDS — Admin Dashboard
// ════════════════════════════════════════
require_once 'auth.php';
requireRole(['admin']);

$user     = sessionUser();
$initials = userInitials();
$roleLbl  = roleLabel();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DDS — Gestion de Stock</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700&family=Satoshi:wght@300;400;500;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="dds-stock.css">
<style>
  /* ── Sidebar footer & logout ── */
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

  /* ── Notification bell ── */
  .notif-wrap { position: relative; }
  .notif-bell {
    width: 38px; height: 38px; border-radius: 10px;
    background: var(--white); border: 1.5px solid var(--gray-200);
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    font-size: 17px; transition: all .18s; position: relative;
  }
  .notif-bell:hover { border-color: var(--blue); background: var(--blue-light); }
  .notif-badge-dot {
    position: absolute; top: -4px; right: -4px;
    min-width: 18px; height: 18px; background: var(--red);
    border-radius: 20px; font-size: 10px; font-weight: 800;
    color: #fff; display: flex; align-items: center; justify-content: center;
    padding: 0 4px; border: 2px solid var(--white);
  }
  .notif-dropdown {
    position: absolute; right: 0; top: 46px; width: 340px;
    background: var(--white); border-radius: var(--r); border: 1.5px solid var(--gray-200);
    box-shadow: var(--shadow-lg); z-index: 200; display: none;
    animation: popIn .2s ease;
  }
  .notif-dropdown.open { display: block; }
  .notif-drop-head {
    padding: 14px 16px 10px; border-bottom: 1px solid var(--gray-100);
    display: flex; align-items: center; justify-content: space-between;
  }
  .notif-drop-title { font-size: 13.5px; font-weight: 800; }
  .notif-list { max-height: 320px; overflow-y: auto; }
  .notif-item {
    padding: 12px 16px; border-bottom: 1px solid var(--gray-100);
    cursor: pointer; transition: background .15s;
    display: flex; gap: 10px; align-items: flex-start;
  }
  .notif-item:hover { background: var(--gray-50); }
  .notif-item.unread { background: #EEF4FF; }
  .notif-item.unread:hover { background: #E5EFFE; }
  .notif-ico { font-size: 18px; flex-shrink: 0; margin-top: 1px; }
  .notif-text { font-size: 12.5px; font-weight: 500; line-height: 1.45; }
  .notif-time { font-size: 10.5px; color: var(--gray-400); margin-top: 3px; }

  /* ── Payment badges ── */
  .badge-payee    { background: var(--green-light); color: #059669; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; align-items: center; }
  .badge-attente  { background: var(--amber-light); color: #b45309; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; align-items: center; }
  .badge-retard   { background: var(--red-light);   color: var(--red); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; align-items: center; }

  /* ── Devis status badges ── */
  .badge-brouillon { background: var(--gray-100); color: var(--gray-600); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-envoye    { background: var(--blue-light); color: var(--blue); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-accepte   { background: var(--green-light); color: #059669; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-refuse    { background: var(--red-light); color: var(--red); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-converti  { background: #EDE9FE; color: #7C3AED; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }

  /* ── Visite status badges ── */
  .badge-planifiee  { background: var(--blue-light); color: var(--blue); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-effectuee  { background: var(--green-light); color: #059669; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-annulee    { background: var(--red-light); color: var(--red); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }

  /* ── Achat status badges ── */
  .badge-recu     { background: var(--green-light); color: #059669; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-partiel  { background: var(--amber-light); color: #b45309; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }
  .badge-en_attente { background: var(--gray-100); color: var(--gray-600); font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 20px; display: inline-flex; }

  /* ── Finance KPI ── */
  .kpi-finance-grid { display: grid; grid-template-columns: repeat(5,1fr); gap: 14px; margin-bottom: 24px; }
  .kpi-finance { background: var(--white); border-radius: var(--r); padding: 18px; box-shadow: var(--shadow); border: 1.5px solid var(--gray-200); animation: fadeUp .4s ease both; }
  .kpi-finance-val { font-size: 20px; font-weight: 800; letter-spacing: -.5px; margin-top: 6px; }
  .kpi-finance-lbl { font-size: 11px; color: var(--gray-400); margin-top: 3px; }

  /* ── Audit log ── */
  .audit-row td { font-size: 12.5px; }
  .audit-action { font-weight: 700; padding: 2px 8px; border-radius: 6px; font-size: 11px; }
  .audit-create { background: var(--green-light); color: #059669; }
  .audit-update { background: var(--blue-light); color: var(--blue); }
  .audit-delete { background: var(--red-light); color: var(--red); }
  .audit-login  { background: var(--amber-light); color: #b45309; }

  /* ── Achat items ── */
  .achat-item-row { display: flex; gap: 8px; align-items: center; padding: 6px 0; border-bottom: 1px solid var(--gray-100); }
  .achat-item-row:last-child { border-bottom: none; }

  /* ── Filter tabs ── */
  .filter-tabs { display: flex; gap: 4px; padding: 12px 22px; border-bottom: 1px solid var(--gray-100); flex-wrap: wrap; }
  .ftab { padding: 6px 14px; font-size: 12.5px; font-weight: 600; border-radius: 8px; cursor: pointer; border: 1.5px solid var(--gray-200); background: var(--white); color: var(--gray-600); font-family: 'Plus Jakarta Sans', sans-serif; transition: all .18s; }
  .ftab:hover { border-color: var(--blue); color: var(--blue); }
  .ftab.active { background: var(--blue); color: #fff; border-color: var(--blue); }

  /* ── Topbar with notif ── */
  .main-topbar {
    display: flex; align-items: center; justify-content: flex-end;
    padding: 0 0 20px; gap: 12px;
  }

  /* ── Chip purple ── */
  .chip-purple { background: #EDE9FE; color: #7C3AED; }

  /* ── Blocked badge ── */
  .badge-bloque { background: var(--red-light); color: var(--red); font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 20px; }

  /* ── Devis builder items ── */
  .devis-line-row { display: flex; gap: 8px; align-items: center; padding: 6px 0; }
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
        <div class="sb-tagline">Gestion de Stock &amp; Clients</div>
      </div>
    </div>
  </div>
  <nav class="sb-nav">
    <div class="sb-section">Principal</div>
    <button class="nav-btn active" onclick="goPage('dashboard',this)"><span class="ico">📊</span>Dashboard</button>
    <button class="nav-btn" onclick="goPage('stock',this)"><span class="ico">📦</span>Stock DDS</button>

    <div class="sb-section">Clients</div>
    <button class="nav-btn" onclick="goPage('doctors',this)"><span class="ico">🦷</span>Mes Dentistes</button>
    <button class="nav-btn" onclick="goPage('dispatch',this)"><span class="ico">🚀</span>Envoyer Produits</button>

    <div class="sb-section">Suivi</div>
    <button class="nav-btn" onclick="goPage('history',this)"><span class="ico">📋</span>Historique<span class="nav-badge" id="hist-badge" style="display:none"></span></button>
    <button class="nav-btn" onclick="goPage('invoices',this)"><span class="ico">🧾</span>Factures</button>
    <button class="nav-btn" onclick="goPage('paiements',this)"><span class="ico">💳</span>Paiements</button>

    <div class="sb-section">Activité</div>
    <button class="nav-btn" onclick="goPage('notifications',this)"><span class="ico">🔔</span>Notifications<span class="nav-badge" id="notif-nav-badge" style="display:none"></span></button>
    <button class="nav-btn" onclick="goPage('visites',this)"><span class="ico">📅</span>Visites</button>
    <button class="nav-btn" onclick="goPage('devis',this)"><span class="ico">📝</span>Devis</button>

    <div class="sb-section">Logistique</div>
    <button class="nav-btn" onclick="goPage('transporteurs',this)"><span class="ico">🚚</span>Transporteurs</button>
    <button class="nav-btn" onclick="goPage('achats',this)"><span class="ico">🛒</span>Achats</button>
    <button class="nav-btn" onclick="goPage('fournisseurs',this)"><span class="ico">🏭</span>Fournisseurs</button>

    <div class="sb-section">Analytique</div>
    <button class="nav-btn" onclick="goPage('finance',this)"><span class="ico">📈</span>Finance</button>
    <button class="nav-btn" onclick="goPage('audit',this)"><span class="ico">🔍</span>Audit Logs</button>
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

<!-- ── Global header with notification bell ── -->
<div class="main-topbar">
  <div class="notif-wrap">
    <button class="notif-bell" onclick="toggleNotifDropdown()" id="notif-bell-btn" title="Notifications">
      🔔
      <span class="notif-badge-dot" id="notif-badge-dot" style="display:none">0</span>
    </button>
    <div class="notif-dropdown" id="notif-dropdown">
      <div class="notif-drop-head">
        <span class="notif-drop-title">Notifications</span>
        <button class="btn btn-ghost btn-xs" onclick="markAllNotifRead()">Tout lu</button>
      </div>
      <div class="notif-list" id="notif-list-drop">
        <div style="padding:20px;text-align:center;color:var(--gray-400);font-size:13px;">Chargement...</div>
      </div>
    </div>
  </div>
</div>

<!-- ══════════ DASHBOARD ══════════ -->
<div id="page-dashboard">
  <div class="topbar">
    <div><div class="page-title">Tableau de Bord</div><div class="page-sub">Vue d'ensemble DDS Company</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="goPage('dispatch',document.querySelector('[onclick*=dispatch]'))">🚀 Envoyer des Produits</button>
    </div>
  </div>
  <div class="kpi-grid">
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon blue">📦</div><span class="chip chip-blue" id="kpi-c1-chip">DDS</span></div><div class="kpi-val" id="kpi-stock-total">27</div><div class="kpi-lbl">Produits en catalogue</div></div>
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon green">🦷</div><span class="chip chip-green">Actifs</span></div><div class="kpi-val" id="kpi-docs">0</div><div class="kpi-lbl">Dentistes enregistrés</div></div>
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon amber">🧾</div><span class="chip chip-amber">Mois</span></div><div class="kpi-val" id="kpi-invoices">0</div><div class="kpi-lbl">Factures générées</div></div>
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon red">⚠️</div><span class="chip chip-red">Stock</span></div><div class="kpi-val" id="kpi-low">0</div><div class="kpi-lbl">Produits stock bas</div></div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 340px;gap:18px;">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">📦 Stock Rapide — Produits DDS</div><button class="btn btn-ghost btn-sm" onclick="goPage('stock',document.querySelector('[onclick*=stock]'))">Voir tout →</button></div>
      <table><thead><tr><th>Produit</th><th>Catégorie</th><th>Stock</th><th>Statut</th></tr></thead>
      <tbody id="dash-stock-table"></tbody></table>
    </div>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div class="panel">
        <div class="panel-head"><div class="panel-title">🦷 Derniers Dentistes</div></div>
        <div id="dash-docs-list" style="padding:6px 0;"></div>
      </div>
      <div class="panel">
        <div class="panel-head"><div class="panel-title">🕐 Activité Récente</div></div>
        <div id="dash-hist" style="padding:4px 0;max-height:200px;overflow-y:auto;"></div>
      </div>
    </div>
  </div>
</div>

<!-- ══════════ STOCK ══════════ -->
<div id="page-stock" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Stock DDS</div><div class="page-sub" id="stock-sub">27 produits · Catalogue complet</div></div>
    <div class="topbar-right">
      <button class="btn btn-ghost" onclick="exportCSV()">⬇ Exporter CSV</button>
      <button class="btn btn-primary" onclick="openStockModal()">+ Entrée Stock</button>
    </div>
  </div>
  <div class="panel">
    <div class="toolbar">
      <div class="srch"><span class="srch-ico">🔍</span><input type="text" placeholder="Rechercher..." id="s-search" oninput="filterStock()"></div>
      <select class="fsel" id="s-cat" onchange="filterStock()">
        <option value="">Toutes catégories</option>
        <option>Kits Chirurgicaux</option><option>Implants</option><option>Piliers</option><option>Transferts & Analogues</option>
      </select>
      <select class="fsel" id="s-status" onchange="filterStock()">
        <option value="">Tous statuts</option>
        <option value="ok">Stock OK</option><option value="low">Stock Bas</option><option value="empty">Épuisé</option>
      </select>
    </div>
    <table>
      <thead><tr><th>Produit</th><th>Catégorie</th><th>Prix DDS (TND)</th><th>Stock</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody id="stock-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ DOCTORS ══════════ -->
<div id="page-doctors" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Mes Dentistes</div><div class="page-sub">Gérez les comptes et offres de vos clients</div></div>
    <div class="topbar-right"><button class="btn btn-primary" onclick="openDocModal()">+ Nouveau Dentiste</button></div>
  </div>
  <div class="doc-grid" id="doctors-grid"></div>
</div>

<!-- ══════════ DISPATCH ══════════ -->
<div id="page-dispatch" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Envoyer des Produits</div><div class="page-sub">Sélectionnez un dentiste et les produits à envoyer</div></div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 360px;gap:20px;">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">1. Choisir le Dentiste</div></div>
      <div style="padding:16px 22px 8px;">
        <select class="finput" id="dispatch-doc" onchange="loadDispatch()" style="width:100%;">
          <option value="">— Sélectionner un dentiste —</option>
        </select>
      </div>
      <div id="dispatch-doc-info" style="padding:0 22px 14px;display:none;">
        <div style="background:var(--blue-light);border-radius:10px;padding:12px 16px;font-size:13px;">
          <strong id="ddi-name"></strong><br>
          <span style="color:var(--gray-600)" id="ddi-offer"></span>
        </div>
      </div>
      <div class="panel-head" style="border-top:1px solid var(--gray-100);"><div class="panel-title">2. Produits à Envoyer</div></div>
      <div style="padding:8px 22px;" id="dispatch-prods-wrap">
        <div style="text-align:center;padding:30px;color:var(--gray-400);font-size:13px;">Sélectionnez d'abord un dentiste</div>
      </div>
    </div>
    <div class="panel" style="align-self:start;position:sticky;top:20px;">
      <div class="panel-head"><div class="panel-title">🧾 Récapitulatif</div></div>
      <div style="padding:16px 20px;" id="dispatch-summary">
        <div style="text-align:center;color:var(--gray-400);font-size:13px;padding:20px 0;">Aucun produit sélectionné</div>
      </div>
      <div style="padding:0 20px 20px;">
        <button class="btn btn-success" style="width:100%;justify-content:center;" onclick="confirmDispatch()" id="dispatch-confirm-btn" disabled>✅ Confirmer & Générer Facture</button>
      </div>
    </div>
  </div>
</div>

<!-- ══════════ HISTORY ══════════ -->
<div id="page-history" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Historique</div><div class="page-sub">Tous les mouvements de stock</div></div>
  </div>
  <div class="panel">
    <div id="history-list" style="max-height:70vh;overflow-y:auto;"></div>
  </div>
</div>

<!-- ══════════ INVOICES ══════════ -->
<div id="page-invoices" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Factures</div><div class="page-sub">Toutes les factures générées</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="goPage('paiements',document.querySelector('[onclick*=paiements]'))">💳 Gérer Paiements</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead><tr><th>N° Facture</th><th>Dentiste</th><th>Date</th><th>Produits</th><th>Total HT</th><th>TVA 19%</th><th>Total TTC</th><th>Statut Paiement</th><th>Actions</th></tr></thead>
      <tbody id="inv-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ PAIEMENTS ══════════ -->
<div id="page-paiements" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Paiements</div><div class="page-sub">Suivi des encaissements et soldes</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openPaiementModal()">+ Enregistrer Paiement</button>
    </div>
  </div>
  <div class="kpi-grid" id="paiement-kpis">
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon blue">🧾</div><span class="chip chip-blue">Facturé</span></div><div class="kpi-val" id="kpi-total-facture">0</div><div class="kpi-lbl">Total Facturé (TND)</div></div>
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon green">✅</div><span class="chip chip-green">Encaissé</span></div><div class="kpi-val" id="kpi-total-encaisse">0</div><div class="kpi-lbl">Total Encaissé (TND)</div></div>
    <div class="kpi"><div class="kpi-top"><div class="kpi-icon red">⚠️</div><span class="chip chip-red">Impayé</span></div><div class="kpi-val" id="kpi-solde-impaye">0</div><div class="kpi-lbl">Solde Impayé (TND)</div></div>
  </div>
  <div class="panel">
    <div class="panel-head"><div class="panel-title">💳 Factures Impayées</div></div>
    <table>
      <thead><tr><th>Dentiste</th><th>N° Facture</th><th>Total TTC</th><th>Payé</th><th>Solde</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody id="paiement-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ NOTIFICATIONS PAGE ══════════ -->
<div id="page-notifications" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Notifications</div><div class="page-sub">Centre de notifications DDS</div></div>
    <div class="topbar-right">
      <button class="btn btn-ghost" onclick="markAllNotifRead()">✓ Tout marquer lu</button>
    </div>
  </div>
  <div class="panel">
    <div id="notif-full-list" style="max-height:70vh;overflow-y:auto;"></div>
  </div>
</div>

<!-- ══════════ VISITES ══════════ -->
<div id="page-visites" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Visites Assignées</div><div class="page-sub">Planification et suivi des visites inspecteurs</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openVisiteModal()">+ Assigner une Visite</button>
    </div>
  </div>
  <div class="panel">
    <div class="filter-tabs" id="visite-filter-tabs">
      <button class="ftab active" onclick="filterVisites('all',this)">Toutes</button>
      <button class="ftab" onclick="filterVisites('planifiee',this)">📅 Planifiée</button>
      <button class="ftab" onclick="filterVisites('effectuee',this)">✅ Effectuée</button>
      <button class="ftab" onclick="filterVisites('annulee',this)">❌ Annulée</button>
    </div>
    <table>
      <thead><tr><th>Inspecteur</th><th>Dentiste</th><th>Date Prévue</th><th>Statut</th><th>Notes</th><th>Actions</th></tr></thead>
      <tbody id="visites-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ DEVIS ══════════ -->
<div id="page-devis" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Devis</div><div class="page-sub">Gestion des offres et devis commerciaux</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openDevisModal()">+ Nouveau Devis</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead><tr><th>N° Devis</th><th>Dentiste</th><th>Total TTC</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody id="devis-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ TRANSPORTEURS ══════════ -->
<div id="page-transporteurs" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Transporteurs</div><div class="page-sub">Gérez vos partenaires de livraison</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openTransporteurModal()">+ Nouveau Transporteur</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead><tr><th>Nom</th><th>Téléphone</th><th>Zone</th><th>Tarif/km</th><th>Statut</th><th>Compte Lié</th><th>Actions</th></tr></thead>
      <tbody id="transporteurs-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ FOURNISSEURS ══════════ -->
<div id="page-fournisseurs" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Fournisseurs</div><div class="page-sub">Vos fournisseurs et partenaires d'approvisionnement</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openFournisseurModal()">+ Nouveau Fournisseur</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead><tr><th>Nom</th><th>Contact</th><th>Téléphone</th><th>Email</th><th>Pays</th><th>Actions</th></tr></thead>
      <tbody id="fournisseurs-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ ACHATS ══════════ -->
<div id="page-achats" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Achats / Bons de Réception</div><div class="page-sub">Suivi des commandes fournisseurs</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openAchatModal()">+ Nouvel Achat</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead><tr><th>Date</th><th>Fournisseur</th><th>Réf. Bon</th><th>Total (TND)</th><th>Statut</th><th>Transporteur</th><th>Actions</th></tr></thead>
      <tbody id="achats-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ FINANCE ══════════ -->
<div id="page-finance" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Finance</div><div class="page-sub">Tableau de bord financier DDS</div></div>
    <div class="topbar-right">
      <button class="btn btn-ghost" onclick="loadFinance()">🔄 Actualiser</button>
    </div>
  </div>
  <div class="kpi-finance-grid">
    <div class="kpi-finance"><div style="font-size:22px;margin-bottom:4px;">🧾</div><div class="kpi-finance-val" id="fin-ventes">—</div><div class="kpi-finance-lbl">Ventes Totales TTC</div></div>
    <div class="kpi-finance"><div style="font-size:22px;margin-bottom:4px;">✅</div><div class="kpi-finance-val" id="fin-encaisse" style="color:var(--green);">—</div><div class="kpi-finance-lbl">Encaissé</div></div>
    <div class="kpi-finance"><div style="font-size:22px;margin-bottom:4px;">⚠️</div><div class="kpi-finance-val" id="fin-impaye" style="color:var(--red);">—</div><div class="kpi-finance-lbl">Impayé</div></div>
    <div class="kpi-finance"><div style="font-size:22px;margin-bottom:4px;">🛒</div><div class="kpi-finance-val" id="fin-achats" style="color:var(--amber);">—</div><div class="kpi-finance-lbl">Achats</div></div>
    <div class="kpi-finance"><div style="font-size:22px;margin-bottom:4px;">📈</div><div class="kpi-finance-val" id="fin-benefice" style="color:var(--blue);">—</div><div class="kpi-finance-lbl">Bénéfice</div></div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">📅 Revenus Mensuels (6 derniers mois)</div></div>
      <table>
        <thead><tr><th>Mois</th><th>Facturé</th><th>Encaissé</th></tr></thead>
        <tbody id="fin-monthly-table"></tbody>
      </table>
    </div>
    <div class="panel">
      <div class="panel-head"><div class="panel-title">🏆 Top 5 Dentistes par CA</div></div>
      <table>
        <thead><tr><th>Dentiste</th><th>CA TTC</th><th>Factures</th></tr></thead>
        <tbody id="fin-top-docs-table"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ══════════ AUDIT LOGS ══════════ -->
<div id="page-audit" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Audit Logs</div><div class="page-sub">Historique complet des actions système</div></div>
  </div>
  <div class="panel">
    <div class="filter-tabs">
      <button class="ftab active" onclick="filterAudit('all',this)">Toutes</button>
      <button class="ftab" onclick="filterAudit('create',this)">Créations</button>
      <button class="ftab" onclick="filterAudit('update',this)">Modifications</button>
      <button class="ftab" onclick="filterAudit('delete',this)">Suppressions</button>
      <button class="ftab" onclick="filterAudit('login',this)">Connexions</button>
    </div>
    <table>
      <thead><tr><th>Date / Heure</th><th>Utilisateur</th><th>Action</th><th>Entité</th><th>Détails</th></tr></thead>
      <tbody id="audit-table" class="audit-row"></tbody>
    </table>
    <div style="padding:16px 22px;border-top:1px solid var(--gray-100);text-align:center;">
      <button class="btn btn-ghost" id="audit-load-more" onclick="loadMoreAudit()">Charger plus...</button>
    </div>
  </div>
</div>

</main>

<!-- ══ MODAL: STOCK ENTRY ══ -->
<div class="backdrop" id="modal-stock">
  <div class="modal modal-sm">
    <div class="modal-head"><div class="modal-title">Entrée de Stock</div><button class="modal-x" onclick="closeM('modal-stock')">✕</button></div>
    <div class="fgrid" style="grid-template-columns:1fr;">
      <div class="fg"><div class="flabel">Produit</div>
        <select class="finput" id="ms-prod"><option value="">Choisir...</option></select>
      </div>
      <div class="fg"><div class="flabel">Quantité reçue</div><input class="finput" type="number" id="ms-qty" min="1" placeholder="0"></div>
      <div class="fg"><div class="flabel">Note (optionnel)</div><input class="finput" id="ms-note" placeholder="ex: Commande fournisseur"></div>
    </div>
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-stock')">Annuler</button><button class="btn btn-primary" onclick="saveStockEntry()">✅ Confirmer</button></div>
  </div>
</div>

<!-- ══ MODAL: ADD DOCTOR ══ -->
<div class="backdrop" id="modal-doc">
  <div class="modal">
    <div class="modal-head"><div class="modal-title" id="doc-modal-title">Nouveau Dentiste</div><button class="modal-x" onclick="closeM('modal-doc')">✕</button></div>
    <div class="fgrid">
      <div class="fg"><div class="flabel">Prénom *</div><input class="finput" id="doc-fn" placeholder="Ahmed"></div>
      <div class="fg"><div class="flabel">Nom *</div><input class="finput" id="doc-ln" placeholder="Ben Ali"></div>
      <div class="fg full"><div class="flabel">Cabinet / Clinique</div><input class="finput" id="doc-clinic" placeholder="Cabinet Dentaire Carthage"></div>
      <div class="fg"><div class="flabel">Téléphone</div><input class="finput" id="doc-tel" placeholder="+216 XX XXX XXX"></div>
      <div class="fg"><div class="flabel">Ville</div><input class="finput" id="doc-city" placeholder="Tunis"></div>
      <div class="fg full"><div class="flabel">Adresse</div><input class="finput" id="doc-addr" placeholder="Rue..."></div>
    </div>
    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--gray-100);">
      <div style="font-size:13px;font-weight:700;margin-bottom:12px;">🎁 Offre (Pack fixe inclus) — laisser vide = prix normal</div>
      <div id="doc-offer-list" style="max-height:300px;overflow-y:auto;"></div>
    </div>
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-doc')">Annuler</button><button class="btn btn-primary" onclick="saveDoctor()" id="doc-save-btn">💾 Enregistrer</button></div>
  </div>
</div>

<!-- ══ MODAL: DOCTOR DETAIL ══ -->
<div class="backdrop" id="modal-doc-detail">
  <div class="modal modal-xl">
    <div class="modal-head">
      <div>
        <div class="modal-title" id="ddd-title">Dr. Nom Prénom</div>
        <div style="font-size:12px;color:var(--gray-400);margin-top:3px;" id="ddd-sub"></div>
      </div>
      <div style="display:flex;gap:8px;align-items:center;">
        <button class="btn btn-danger btn-sm" id="doc-block-btn" onclick="toggleBlockDoctor()">🔒 Bloquer</button>
        <button class="modal-x" onclick="closeM('modal-doc-detail')">✕</button>
      </div>
    </div>
    <div class="tabs" style="margin-bottom:16px;">
      <button class="tab active" onclick="docTab('offer',this)">🎁 Offre Active</button>
      <button class="tab" onclick="docTab('history',this)">📋 Historique</button>
    </div>
    <div id="ddd-offer"></div>
    <div id="ddd-history" style="display:none;"></div>
    <div class="mfoot no-print">
      <button class="btn btn-ghost" onclick="closeM('modal-doc-detail')">Fermer</button>
      <button class="btn btn-primary" onclick="openDocModal(currentDocId)" style="margin-right:auto;">✏️ Modifier</button>
      <button class="btn btn-primary" onclick="closeM('modal-doc-detail');goPage('dispatch',document.querySelector('[onclick*=dispatch]'));preselectDoc()">🚀 Envoyer Produits</button>
    </div>
  </div>
</div>

<!-- ══ MODAL: INVOICE ══ -->
<div class="backdrop" id="modal-invoice">
  <div class="modal modal-xl">
    <div class="modal-head no-print">
      <div class="modal-title">🧾 Facture Générée</div>
      <button class="modal-x" onclick="closeM('modal-invoice')">✕</button>
    </div>
    <div id="invoice-print"></div>
    <div class="mfoot no-print">
      <button class="btn btn-ghost" onclick="closeM('modal-invoice')">Fermer</button>
      <button class="btn btn-primary" onclick="printInvoice()">🖨 Imprimer / PDF</button>
    </div>
  </div>
</div>

<!-- ══ MODAL: PAIEMENT ══ -->
<div class="backdrop" id="modal-paiement">
  <div class="modal">
    <div class="modal-head"><div class="modal-title">💳 Enregistrer un Paiement</div><button class="modal-x" onclick="closeM('modal-paiement')">✕</button></div>
    <div class="fgrid">
      <div class="fg full"><div class="flabel">Facture *</div>
        <select class="finput" id="pm-invoice"><option value="">— Sélectionner une facture —</option></select>
      </div>
      <div class="fg"><div class="flabel">Montant (TND) *</div><input class="finput" type="number" id="pm-montant" min="0" step="0.01" placeholder="0.00"></div>
      <div class="fg"><div class="flabel">Date *</div><input class="finput" type="date" id="pm-date"></div>
      <div class="fg"><div class="flabel">Mode de paiement</div>
        <select class="finput" id="pm-mode">
          <option value="especes">Espèces</option>
          <option value="cheque">Chèque</option>
          <option value="virement">Virement</option>
          <option value="carte">Carte bancaire</option>
        </select>
      </div>
      <div class="fg full"><div class="flabel">Notes</div><input class="finput" id="pm-notes" placeholder="Remarques..."></div>
    </div>
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-paiement')">Annuler</button><button class="btn btn-primary" onclick="savePaiement()">💾 Enregistrer</button></div>
  </div>
</div>

<!-- ══ MODAL: VISITE ══ -->
<div class="backdrop" id="modal-visite">
  <div class="modal">
    <div class="modal-head"><div class="modal-title" id="visite-modal-title">Assigner une Visite</div><button class="modal-x" onclick="closeM('modal-visite')">✕</button></div>
    <div class="fgrid">
      <div class="fg"><div class="flabel">Inspecteur *</div>
        <select class="finput" id="vis-inspecteur"><option value="">— Choisir —</option></select>
      </div>
      <div class="fg"><div class="flabel">Dentiste *</div>
        <select class="finput" id="vis-doctor"><option value="">— Choisir —</option></select>
      </div>
      <div class="fg"><div class="flabel">Date Prévue *</div><input class="finput" type="date" id="vis-date"></div>
      <div class="fg"><div class="flabel">Statut</div>
        <select class="finput" id="vis-statut">
          <option value="planifiee">Planifiée</option>
          <option value="effectuee">Effectuée</option>
          <option value="annulee">Annulée</option>
        </select>
      </div>
      <div class="fg full"><div class="flabel">Notes</div><textarea class="finput" id="vis-notes" rows="3" placeholder="Objectifs de la visite..."></textarea></div>
    </div>
    <input type="hidden" id="vis-id">
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-visite')">Annuler</button><button class="btn btn-primary" onclick="saveVisite()">💾 Enregistrer</button></div>
  </div>
</div>

<!-- ══ MODAL: DEVIS ══ -->
<div class="backdrop" id="modal-devis">
  <div class="modal modal-xl">
    <div class="modal-head"><div class="modal-title" id="devis-modal-title">Nouveau Devis</div><button class="modal-x" onclick="closeM('modal-devis')">✕</button></div>
    <div class="fgrid" style="margin-bottom:16px;">
      <div class="fg"><div class="flabel">Dentiste *</div>
        <select class="finput" id="dv-doctor"><option value="">— Sélectionner —</option></select>
      </div>
      <div class="fg"><div class="flabel">Date</div><input class="finput" type="date" id="dv-date"></div>
      <div class="fg full"><div class="flabel">Notes</div><input class="finput" id="dv-notes" placeholder="Conditions, remarques..."></div>
    </div>
    <div style="border-top:1px solid var(--gray-100);padding-top:14px;margin-bottom:12px;">
      <div style="font-size:13px;font-weight:700;margin-bottom:10px;">Lignes de produits</div>
      <div id="dv-lines"></div>
      <button class="btn btn-ghost btn-sm" onclick="addDevisLine()" style="margin-top:8px;">+ Ajouter ligne</button>
    </div>
    <div style="background:var(--gray-50);border-radius:10px;padding:14px 16px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:3px 0;"><span>Sous-total HT</span><span id="dv-ht">0.00 TND</span></div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:3px 0;color:var(--gray-400);"><span>TVA 19%</span><span id="dv-tva">0.00 TND</span></div>
      <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;padding:8px 0 0;color:var(--blue);border-top:1px solid var(--gray-200);margin-top:6px;"><span>TOTAL TTC</span><span id="dv-ttc">0.00 TND</span></div>
    </div>
    <input type="hidden" id="dv-id">
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-devis')">Annuler</button><button class="btn btn-primary" onclick="saveDevis()">💾 Enregistrer Devis</button></div>
  </div>
</div>

<!-- ══ MODAL: TRANSPORTEUR ══ -->
<div class="backdrop" id="modal-transporteur">
  <div class="modal modal-sm">
    <div class="modal-head"><div class="modal-title" id="trans-modal-title">Nouveau Transporteur</div><button class="modal-x" onclick="closeM('modal-transporteur')">✕</button></div>
    <div class="fgrid" style="grid-template-columns:1fr;">
      <div class="fg"><div class="flabel">Nom *</div><input class="finput" id="tr-nom" placeholder="Nom du transporteur"></div>
      <div class="fg"><div class="flabel">Téléphone</div><input class="finput" id="tr-tel" placeholder="+216..."></div>
      <div class="fg"><div class="flabel">Zone de couverture</div><input class="finput" id="tr-zone" placeholder="ex: Grand Tunis, Nord..."></div>
      <div class="fg"><div class="flabel">Tarif par km (TND)</div><input class="finput" type="number" id="tr-tarif" min="0" step="0.01" placeholder="0.00"></div>
      <div class="fg"><div class="flabel">Statut</div>
        <select class="finput" id="tr-actif">
          <option value="1">Actif</option>
          <option value="0">Inactif</option>
        </select>
      </div>
      <div class="fg"><div class="flabel">🔗 Lier à un compte utilisateur (optionnel)</div>
        <select class="finput" id="tr-user">
          <option value="">— Aucun —</option>
        </select>
        <div style="font-size:11px;color:var(--gray-400);margin-top:4px;">Le transporteur pourra voir ses livraisons depuis son espace</div>
      </div>
    </div>
    <input type="hidden" id="tr-id">
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-transporteur')">Annuler</button><button class="btn btn-primary" onclick="saveTransporteur()">💾 Enregistrer</button></div>
  </div>
</div>

<!-- ══ MODAL: FOURNISSEUR ══ -->
<div class="backdrop" id="modal-fournisseur">
  <div class="modal">
    <div class="modal-head"><div class="modal-title" id="four-modal-title">Nouveau Fournisseur</div><button class="modal-x" onclick="closeM('modal-fournisseur')">✕</button></div>
    <div class="fgrid">
      <div class="fg"><div class="flabel">Nom *</div><input class="finput" id="fo-nom" placeholder="Société..."></div>
      <div class="fg"><div class="flabel">Contact</div><input class="finput" id="fo-contact" placeholder="Nom du responsable"></div>
      <div class="fg"><div class="flabel">Téléphone</div><input class="finput" id="fo-tel" placeholder="+216..."></div>
      <div class="fg"><div class="flabel">Email</div><input class="finput" type="email" id="fo-email" placeholder="email@fournisseur.com"></div>
      <div class="fg full"><div class="flabel">Adresse</div><input class="finput" id="fo-adresse" placeholder="Adresse complète"></div>
      <div class="fg"><div class="flabel">Pays</div><input class="finput" id="fo-pays" placeholder="Tunisie"></div>
    </div>
    <input type="hidden" id="fo-id">
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-fournisseur')">Annuler</button><button class="btn btn-primary" onclick="saveFournisseur()">💾 Enregistrer</button></div>
  </div>
</div>

<!-- ══ MODAL: ACHAT ══ -->
<div class="backdrop" id="modal-achat">
  <div class="modal modal-xl">
    <div class="modal-head"><div class="modal-title" id="achat-modal-title">Nouvel Achat</div><button class="modal-x" onclick="closeM('modal-achat')">✕</button></div>
    <div class="fgrid" style="margin-bottom:16px;">
      <div class="fg"><div class="flabel">Fournisseur *</div>
        <select class="finput" id="ac-fournisseur"><option value="">— Choisir —</option></select>
      </div>
      <div class="fg"><div class="flabel">Référence Bon *</div><input class="finput" id="ac-ref" placeholder="BON-XXXX"></div>
      <div class="fg"><div class="flabel">Date *</div><input class="finput" type="date" id="ac-date"></div>
      <div class="fg"><div class="flabel">Statut</div>
        <select class="finput" id="ac-statut">
          <option value="recu">Reçu</option>
          <option value="partiel">Partiel</option>
          <option value="en_attente">En attente</option>
        </select>
      </div>
      <div class="fg full"><div class="flabel">Transporteur (optionnel)</div>
        <select class="finput" id="ac-transporteur"><option value="">— Aucun —</option></select>
      </div>
      <div class="fg full"><div class="flabel">Notes</div><input class="finput" id="ac-notes" placeholder="Remarques sur la commande..."></div>
    </div>
    <div style="border-top:1px solid var(--gray-100);padding-top:14px;margin-bottom:12px;">
      <div style="font-size:13px;font-weight:700;margin-bottom:10px;">Articles reçus</div>
      <div id="ac-items"></div>
      <button class="btn btn-ghost btn-sm" onclick="addAchatItem()" style="margin-top:8px;">+ Ajouter article</button>
    </div>
    <div style="background:var(--gray-50);border-radius:10px;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;">
      <span style="font-size:13px;font-weight:600;">Total calculé</span>
      <span style="font-size:16px;font-weight:800;color:var(--blue);" id="ac-total">0.00 TND</span>
    </div>
    <input type="hidden" id="ac-id">
    <div class="mfoot"><button class="btn btn-ghost" onclick="closeM('modal-achat')">Annuler</button><button class="btn btn-primary" onclick="saveAchat()">💾 Enregistrer</button></div>
  </div>
</div>

<div class="toast" id="toast"><span id="toast-ico">✅</span><span id="toast-msg">OK</span></div>

<script src="dds-stock.js"></script>
<script>
// ════════════════════════════════════════
// EXTENDED STATE
// ════════════════════════════════════════
let transporteurs = [];
let fournisseurs  = [];
let achats        = [];
let devisList     = [];
let visites       = [];
let paiements     = [];
let financeData   = {};
let notifCount    = 0;
let auditLogs     = [];
let auditOffset   = 0;
let auditFilter   = 'all';
let visiteFilter  = 'all';
let notifOpen     = false;

// ════════════════════════════════════════
// EXTENDED INIT — patch the existing init
// ════════════════════════════════════════
const _origInit = init;
// We redefine init to also load extended data after the original
(async function patchInit() {
  // Wait for original init to settle then load extras
  await _origInit.call(window);
  try {
    const [trans, fours, ach, devs, vis, pays] = await Promise.all([
      api('get_transporteurs'),
      api('get_fournisseurs'),
      api('get_achats'),
      api('get_devis'),
      api('get_visites'),
      api('get_paiements'),
    ]);
    transporteurs = trans  || [];
    fournisseurs  = fours  || [];
    // Normalize achats: map DB snake_case → camelCase
    achats = (ach || []).map(a => ({
      ...a,
      fournisseurId:  a.fournisseur_id,
      fournisseurNom: a.fournisseur_nom || a.fournisseur_nom_join || '',
      transporteurId: a.transporteur_id,
      transporteurNom:a.transporteur_nom || '',
      ref:            a.ref_bon,
      date:           a.date_achat,
    }));
    devisList = (devs || []).map(d => ({
      ...d,
      docId:   +d.doc_id,
      docName: d.doc_name,
      date:    d.date_str,
      items:   d.items_json ? JSON.parse(d.items_json) : [],
    }));
    // Normalize visites: map DB snake_case → camelCase
    visites = (vis || []).map(v => ({
      ...v,
      inspecteurId:  +v.inspecteur_id,
      inspecteur:    v.inspecteur_nom,
      docId:         +v.doc_id,
      docName:       v.doc_nom,
      date:          v.date_prevue,
      notes:         v.notes_admin,
    }));
    // Normalize paiements: map invoice_id → invoiceId
    paiements = (pays || []).map(p => ({
      ...p,
      invoiceId: p.invoice_id,
    }));
    updateNotifBadge();
  } catch(e) {
    // Extended data may not be available yet — silently fail
    console.warn('Extended data not available:', e.message);
  }
})();

// ════════════════════════════════════════
// EXTENDED NAVIGATION — patch goPage
// ════════════════════════════════════════
const _origGoPage = goPage;
goPage = function(page, btn) {
  const extendedRenders = {
    paiements:      renderPaiements,
    notifications:  renderNotificationsPage,
    visites:        renderVisites,
    devis:          renderDevis,
    transporteurs:  renderTransporteurs,
    fournisseurs:   renderFournisseurs,
    achats:         renderAchats,
    finance:        loadFinance,
    audit:          loadAuditLogs,
  };
  _origGoPage(page, btn);
  if (extendedRenders[page]) extendedRenders[page]();
};

// Extend renders map in existing goPage (already handled above via override)

// ════════════════════════════════════════
// NOTIFICATIONS
// ════════════════════════════════════════
async function updateNotifBadge() {
  try {
    const res = await api('get_notif_count');
    notifCount = (res && res.count) ? +res.count : 0;
    const dot = document.getElementById('notif-badge-dot');
    const navBadge = document.getElementById('notif-nav-badge');
    if (notifCount > 0) {
      dot.textContent = notifCount > 99 ? '99+' : notifCount;
      dot.style.display = 'flex';
      navBadge.textContent = notifCount;
      navBadge.style.display = 'inline-flex';
    } else {
      dot.style.display = 'none';
      navBadge.style.display = 'none';
    }
  } catch(e) {}
}

// Poll every 30s
setInterval(updateNotifBadge, 30000);

async function toggleNotifDropdown() {
  notifOpen = !notifOpen;
  const drop = document.getElementById('notif-dropdown');
  drop.classList.toggle('open', notifOpen);
  if (notifOpen) await loadNotifDropdown();
}

async function loadNotifDropdown() {
  const list = document.getElementById('notif-list-drop');
  try {
    const notifs = await api('get_notifications') || [];
    if (!notifs.length) {
      list.innerHTML = '<div style="padding:20px;text-align:center;color:var(--gray-400);font-size:13px;">Aucune notification</div>';
      return;
    }
    list.innerHTML = notifs.map(n => `
      <div class="notif-item ${+n.lu ? '' : 'unread'}" onclick="markNotifRead(${n.id})">
        <div class="notif-ico">🔔</div>
        <div>
          <div class="notif-text">${n.message || n.title}</div>
          <div class="notif-time">${n.created_at || ''}</div>
        </div>
      </div>`).join('');
  } catch(e) {
    list.innerHTML = '<div style="padding:20px;text-align:center;color:var(--gray-400);font-size:13px;">Données non disponibles</div>';
  }
}

async function markNotifRead(id) {
  try {
    await api('mark_notif_read', { id });
    updateNotifBadge();
    loadNotifDropdown();
  } catch(e) {}
}

async function markAllNotifRead() {
  try {
    await api('mark_notif_read', { all: true });
    updateNotifBadge();
    loadNotifDropdown();
    renderNotificationsPage();
    showToast('✓ Toutes les notifications marquées lues');
  } catch(e) {}
}

async function renderNotificationsPage() {
  const list = document.getElementById('notif-full-list');
  try {
    const notifs = await api('get_notifications') || [];
    if (!notifs.length) {
      list.innerHTML = '<div style="text-align:center;padding:50px;color:var(--gray-400);">Aucune notification</div>';
      return;
    }
    list.innerHTML = notifs.map(n => `
      <div class="hist-item" style="${!+n.lu ? 'background:#EEF4FF;' : ''}">
        <div class="hist-dot out" style="font-size:17px;">🔔</div>
        <div class="hist-main">
          <div class="hist-title">${n.message || n.title}</div>
          <div class="hist-sub">${n.created_at || ''}</div>
        </div>
        <div>
          ${!+n.lu ? `<button class="btn btn-ghost btn-xs" onclick="markNotifRead(${n.id})">Lire</button>` : '<span style="font-size:11px;color:var(--gray-400);">Lu</span>'}
        </div>
      </div>`).join('');
  } catch(e) {
    list.innerHTML = '<div style="text-align:center;padding:50px;color:var(--gray-400);">Données non disponibles</div>';
  }
}

// Close notif dropdown when clicking outside
document.addEventListener('click', e => {
  const wrap = document.querySelector('.notif-wrap');
  if (wrap && !wrap.contains(e.target)) {
    notifOpen = false;
    document.getElementById('notif-dropdown').classList.remove('open');
  }
});

// ════════════════════════════════════════
// PAIEMENTS
// ════════════════════════════════════════
function paiementStatutBadge(statut) {
  if (!statut || statut === 'en_attente') return '<span class="badge-attente">En attente</span>';
  if (statut === 'payee') return '<span class="badge-payee">Payée</span>';
  if (statut === 'en_retard') return '<span class="badge-retard">En retard</span>';
  return `<span class="badge-attente">${statut}</span>`;
}

function renderPaiements() {
  // KPIs
  const totalFacture  = invoices.reduce((s, inv) => s + +(inv.ttc || 0), 0);
  const totalEncaisse = paiements.reduce((s, p)   => s + +(p.montant || 0), 0);
  const soldeImpaye   = Math.max(0, totalFacture - totalEncaisse);
  document.getElementById('kpi-total-facture').textContent  = totalFacture.toFixed(2);
  document.getElementById('kpi-total-encaisse').textContent = totalEncaisse.toFixed(2);
  document.getElementById('kpi-solde-impaye').textContent   = soldeImpaye.toFixed(2);

  // Table: unpaid invoices
  const paid = {};
  paiements.forEach(p => { paid[p.invoiceId] = (paid[p.invoiceId] || 0) + +(p.montant || 0); });

  const rows = invoices.map(inv => {
    const paye  = paid[inv.id] || 0;
    const solde = Math.max(0, +(inv.ttc || 0) - paye);
    const statut = solde <= 0 ? 'payee' : (new Date(inv.date) < new Date(Date.now() - 30*24*3600000) ? 'en_retard' : 'en_attente');
    return `<tr>
      <td>${inv.docName}</td>
      <td style="font-weight:700;color:var(--blue);">${inv.id}</td>
      <td>${(+inv.ttc).toFixed(2)} TND</td>
      <td style="color:var(--green);font-weight:700;">${paye.toFixed(2)} TND</td>
      <td style="font-weight:800;color:${solde > 0 ? 'var(--red)' : 'var(--green)'};">${solde.toFixed(2)} TND</td>
      <td>${inv.date}</td>
      <td>
        ${paiementStatutBadge(statut)}
        ${solde > 0 ? `<button class="btn btn-primary btn-xs" style="margin-left:6px;" onclick="openPaiementModal('${inv.id}')">💳 Payer</button>` : ''}
      </td>
    </tr>`;
  });
  document.getElementById('paiement-table').innerHTML = rows.join('') || '<tr><td colspan="7" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune facture</td></tr>';
}

function openPaiementModal(invId) {
  const sel = document.getElementById('pm-invoice');
  sel.innerHTML = '<option value="">— Sélectionner une facture —</option>'
    + invoices.map(inv => `<option value="${inv.id}">${inv.id} — ${inv.docName} — ${(+inv.ttc).toFixed(2)} TND</option>`).join('');
  if (invId) sel.value = invId;
  document.getElementById('pm-date').value = new Date().toISOString().split('T')[0];
  document.getElementById('pm-montant').value = '';
  document.getElementById('pm-notes').value = '';
  openM('modal-paiement');
}

async function savePaiement() {
  const invId   = document.getElementById('pm-invoice').value;
  const montant = parseFloat(document.getElementById('pm-montant').value) || 0;
  const date    = document.getElementById('pm-date').value;
  const mode    = document.getElementById('pm-mode').value;
  const notes   = document.getElementById('pm-notes').value;
  if (!invId)   { showToast('⚠️ Sélectionnez une facture', 'error'); return; }
  if (!montant) { showToast('⚠️ Montant requis', 'error'); return; }
  if (!date)    { showToast('⚠️ Date requise', 'error'); return; }
  try {
    const res = await api('add_paiement', { invoiceId: invId, docId: invoices.find(i=>i.id===invId)?.docId||0, montant, date, mode, notes });
    paiements.push({ id: res.id, invoiceId: invId, montant, date, mode, notes });
    closeM('modal-paiement');
    renderPaiements();
    renderInvoices();
    showToast(`💳 Paiement de ${montant.toFixed(2)} TND enregistré!`, 'success');
  } catch(e) {
    showToast('❌ Erreur enregistrement paiement', 'error');
  }
}

// ════════════════════════════════════════
// PATCH renderInvoices to add payment badge
// ════════════════════════════════════════
const _origRenderInvoices = renderInvoices;
renderInvoices = function() {
  const paid = {};
  paiements.forEach(p => { paid[p.invoiceId] = (paid[p.invoiceId] || 0) + +(p.montant || 0); });
  document.getElementById('inv-table').innerHTML = invoices.length
    ? invoices.map(inv => {
        const paye   = paid[inv.id] || 0;
        const solde  = Math.max(0, +(inv.ttc || 0) - paye);
        const statut = solde <= 0 ? 'payee' : (new Date(inv.date) < new Date(Date.now() - 30*24*3600000) ? 'en_retard' : 'en_attente');
        return `<tr>
          <td style="font-weight:700;color:var(--blue);">${inv.id}</td>
          <td>${inv.docName}</td>
          <td>${inv.date}</td>
          <td>${inv.items.length} produit(s)</td>
          <td>${(+inv.ht).toFixed(2)} TND</td>
          <td>${(+inv.tva).toFixed(2)} TND</td>
          <td style="font-weight:800;">${(+inv.ttc).toFixed(2)} TND</td>
          <td>${paiementStatutBadge(statut)}</td>
          <td>
            <div class="action-row">
              <button class="btn btn-ghost btn-xs" onclick='showInvoice(${JSON.stringify(inv).replace(/'/g,"&#39;")})'>🧾 Voir</button>
              ${solde > 0 ? `<button class="btn btn-primary btn-xs" onclick="openPaiementModal('${inv.id}')">💳 Payer</button>` : ''}
            </div>
          </td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="9" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune facture</td></tr>';
};

// ════════════════════════════════════════
// VISITES
// ════════════════════════════════════════
function visiteBadge(statut) {
  if (statut === 'effectuee') return '<span class="badge-effectuee">✅ Effectuée</span>';
  if (statut === 'annulee')   return '<span class="badge-annulee">❌ Annulée</span>';
  return '<span class="badge-planifiee">📅 Planifiée</span>';
}

function renderVisites() {
  const filtered = visiteFilter === 'all' ? visites : visites.filter(v => v.statut === visiteFilter);
  document.getElementById('visites-table').innerHTML = filtered.length
    ? filtered.map(v => `<tr>
        <td style="font-weight:600;">${v.inspecteur || '—'}</td>
        <td>${v.docName || '—'}</td>
        <td>${v.date || '—'}</td>
        <td>${visiteBadge(v.statut)}</td>
        <td style="max-width:200px;font-size:12px;color:var(--gray-600);">${v.notes || '—'}</td>
        <td>
          <div class="action-row">
            <button class="btn btn-ghost btn-xs" onclick="openVisiteModal(${v.id})">✏️</button>
            <button class="btn btn-danger btn-xs" onclick="deleteVisite(${v.id})">🗑</button>
          </div>
        </td>
      </tr>`).join('')
    : '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune visite</td></tr>';
}

function filterVisites(f, btn) {
  visiteFilter = f;
  document.querySelectorAll('#visite-filter-tabs .ftab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  renderVisites();
}

async function openVisiteModal(id) {
  document.getElementById('visite-modal-title').textContent = id ? 'Modifier Visite' : 'Assigner une Visite';
  document.getElementById('vis-id').value = id || '';
  // Fill doctor dropdown
  const docSel = document.getElementById('vis-doctor');
  docSel.innerHTML = '<option value="">— Choisir —</option>'
    + doctors.map(d => `<option value="${d.id}">Dr. ${d.fn} ${d.ln} · ${d.city}</option>`).join('');
  // Fill inspecteur dropdown
  const insSel = document.getElementById('vis-inspecteur');
  try {
    const insp = await api('get_inspecteurs') || [];
    insSel.innerHTML = '<option value="">— Choisir —</option>'
      + insp.map(i => `<option value="${i.id}" data-nom="${i.name}">${i.name}</option>`).join('');
  } catch(e) {
    insSel.innerHTML = '<option value="">— Saisir manuellement —</option>';
  }
  if (id) {
    const v = visites.find(x => +x.id === +id);
    if (v) {
      insSel.value = v.inspecteurId || v.inspecteur_id || '';
      docSel.value = v.docId || v.doc_id || '';
      document.getElementById('vis-date').value   = v.date   || v.date_prevue  || '';
      document.getElementById('vis-statut').value = v.statut || 'planifiee';
      document.getElementById('vis-notes').value  = v.notes  || v.notes_admin  || '';
    }
  } else {
    document.getElementById('vis-date').value   = '';
    document.getElementById('vis-statut').value = 'planifiee';
    document.getElementById('vis-notes').value  = '';
  }
  openM('modal-visite');
}

async function saveVisite() {
  const insSel       = document.getElementById('vis-inspecteur');
  const inspecteurId = parseInt(insSel.value) || null;
  const selOpt       = insSel.options[insSel.selectedIndex];
  const inspecteurNom= selOpt ? (selOpt.dataset.nom || selOpt.text) : '';
  const docId        = parseInt(document.getElementById('vis-doctor').value) || null;
  const datePrevue   = document.getElementById('vis-date').value;
  const notes        = document.getElementById('vis-notes').value;
  const id           = parseInt(document.getElementById('vis-id').value) || null;
  if (!inspecteurId) { showToast('⚠️ Sélectionnez un inspecteur', 'error'); return; }
  if (!docId)        { showToast('⚠️ Sélectionnez un dentiste', 'error'); return; }
  if (!datePrevue)   { showToast('⚠️ Date requise', 'error'); return; }
  const d = doctors.find(x => +x.id === docId);
  const docNom = d ? `Dr. ${d.fn} ${d.ln}` : '';
  try {
    const res = await api('save_visite', { id, inspecteurId, inspecteurNom, docId, docNom, datePrevue, notes });
    const entry = { id: res.id || id, inspecteurId, inspecteur: inspecteurNom, docId, docName: docNom, date: datePrevue, statut: 'planifiee', notes };
    if (id) { const idx = visites.findIndex(v => +v.id === +id); if (idx >= 0) visites[idx] = entry; }
    else visites.unshift(entry);
    closeM('modal-visite');
    renderVisites();
    showToast('📅 Visite enregistrée!', 'success');
  } catch(e) {
    showToast('❌ Erreur sauvegarde visite', 'error');
  }
}

async function deleteVisite(id) {
  if (!confirm('Supprimer cette visite?')) return;
  try {
    await api('delete_visite', { id });
    visites = visites.filter(v => v.id !== id);
    renderVisites();
    showToast('🗑 Visite supprimée', 'success');
  } catch(e) { showToast('❌ Erreur suppression', 'error'); }
}

// ════════════════════════════════════════
// DEVIS
// ════════════════════════════════════════
function devisBadge(statut) {
  const badges = {
    brouillon: '<span class="badge-brouillon">Brouillon</span>',
    envoye:    '<span class="badge-envoye">Envoyé</span>',
    accepte:   '<span class="badge-accepte">✅ Accepté</span>',
    refuse:    '<span class="badge-refuse">❌ Refusé</span>',
    converti:  '<span class="badge-converti">🔄 Converti</span>',
  };
  return badges[statut] || `<span class="badge-brouillon">${statut}</span>`;
}

function renderDevis() {
  document.getElementById('devis-table').innerHTML = devisList.length
    ? devisList.map(dv => `<tr>
        <td style="font-weight:700;color:var(--blue);">${dv.id}</td>
        <td>${dv.docName || '—'}</td>
        <td style="font-weight:800;">${(+dv.ttc || 0).toFixed(2)} TND</td>
        <td>${devisBadge(dv.statut)}</td>
        <td>${dv.date || '—'}</td>
        <td>
          <div class="action-row">
            <button class="btn btn-ghost btn-xs" onclick="openDevisModal(${dv.id})">✏️ Modifier</button>
            ${dv.statut === 'accepte' ? `<button class="btn btn-primary btn-xs" onclick="convertDevis(${dv.id})">🔄 Facture</button>` : ''}
            <button class="btn btn-ghost btn-xs" onclick="printDevis(${dv.id})">🖨</button>
          </div>
        </td>
      </tr>`).join('')
    : '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun devis</td></tr>';
}

let devisLines = [];

function openDevisModal(id) {
  document.getElementById('devis-modal-title').textContent = id ? 'Modifier Devis' : 'Nouveau Devis';
  document.getElementById('dv-id').value = id || '';
  document.getElementById('dv-date').value = new Date().toISOString().split('T')[0];
  document.getElementById('dv-notes').value = '';
  // Doctor dropdown
  const docSel = document.getElementById('dv-doctor');
  docSel.innerHTML = '<option value="">— Sélectionner —</option>'
    + doctors.map(d => `<option value="${d.id}">Dr. ${d.fn} ${d.ln} · ${d.city}</option>`).join('');
  if (id) {
    const dv = devisList.find(x => x.id === id);
    if (dv) {
      docSel.value = dv.docId || '';
      document.getElementById('dv-date').value  = dv.date  || '';
      document.getElementById('dv-notes').value = dv.notes || '';
      devisLines = (dv.items || []).map(it => ({ ...it }));
    }
  } else {
    devisLines = [{ prodId: '', qty: 1, price: 0 }];
  }
  renderDevisLines();
  openM('modal-devis');
}

function renderDevisLines() {
  document.getElementById('dv-lines').innerHTML = devisLines.map((line, i) => `
    <div class="devis-line-row">
      <select class="finput" style="flex:2;" onchange="devisLineChange(${i},'prod',this.value)">
        <option value="">— Produit —</option>
        ${DDS_PRODUCTS.map(p => `<option value="${p.id}" ${+line.prodId === p.id ? 'selected' : ''}>${p.name}</option>`).join('')}
      </select>
      <input class="finput" type="number" min="1" value="${line.qty}" style="width:70px;text-align:center;" onchange="devisLineChange(${i},'qty',this.value)" placeholder="Qté">
      <input class="finput" type="number" min="0" step="0.01" value="${line.price}" style="width:100px;" onchange="devisLineChange(${i},'price',this.value)" placeholder="Prix HT">
      <span style="min-width:80px;text-align:right;font-weight:700;font-size:13px;">${((+line.qty) * (+line.price)).toFixed(2)} TND</span>
      <button class="btn btn-danger btn-xs" onclick="removeDevisLine(${i})">✕</button>
    </div>`).join('');
  updateDevisTotals();
}

function devisLineChange(i, field, val) {
  if (field === 'prod') {
    const p = DDS_PRODUCTS.find(x => +x.id === +val);
    devisLines[i].prodId = +val || '';
    devisLines[i].price  = p ? +p.price : 0;
    devisLines[i].name   = p ? p.name   : '';
    renderDevisLines();
  } else if (field === 'qty') {
    devisLines[i].qty = parseInt(val) || 1;
    updateDevisTotals();
    // update the displayed subtotal for this line
    renderDevisLines();
  } else if (field === 'price') {
    devisLines[i].price = parseFloat(val) || 0;
    updateDevisTotals();
    renderDevisLines();
  }
}

function addDevisLine() {
  devisLines.push({ prodId: '', qty: 1, price: 0 });
  renderDevisLines();
}

function removeDevisLine(i) {
  devisLines.splice(i, 1);
  renderDevisLines();
}

function updateDevisTotals() {
  const ht  = devisLines.reduce((s, l) => s + (+l.qty) * (+l.price), 0);
  const tva = ht * 0.19;
  const ttc = ht + tva;
  document.getElementById('dv-ht').textContent  = ht.toFixed(2)  + ' TND';
  document.getElementById('dv-tva').textContent = tva.toFixed(2) + ' TND';
  document.getElementById('dv-ttc').textContent = ttc.toFixed(2) + ' TND';
  return { ht, tva, ttc };
}

async function saveDevis() {
  const docId = parseInt(document.getElementById('dv-doctor').value) || null;
  const date  = document.getElementById('dv-date').value;
  const notes = document.getElementById('dv-notes').value;
  const id    = parseInt(document.getElementById('dv-id').value) || null;
  if (!docId) { showToast('⚠️ Sélectionnez un dentiste', 'error'); return; }
  const validLines = devisLines.filter(l => l.prodId && l.qty > 0);
  if (!validLines.length) { showToast('⚠️ Ajoutez au moins un produit', 'error'); return; }
  const { ht, tva, ttc } = updateDevisTotals();
  const d = doctors.find(x => x.id === docId);
  try {
    const res = await api('save_devis', { id, docId, date, notes, items: validLines, ht, tva, ttc });
    const entry = { id: res.id || id, docId, docName: d ? `Dr. ${d.fn} ${d.ln}` : '', date, notes, items: validLines, ht, tva, ttc, statut: id ? (devisList.find(x=>x.id===id)?.statut || 'brouillon') : 'brouillon' };
    if (id) { const idx = devisList.findIndex(x => x.id === id); if (idx >= 0) devisList[idx] = entry; }
    else devisList.unshift(entry);
    closeM('modal-devis');
    renderDevis();
    showToast(`📝 Devis ${res.id || id} enregistré!`, 'success');
  } catch(e) {
    showToast('❌ Erreur sauvegarde devis', 'error');
  }
}

async function convertDevis(id) {
  if (!confirm('Convertir ce devis en facture?')) return;
  try {
    const res = await api('confirm_devis', { devisId: id });
    const idx = devisList.findIndex(x => x.id === id);
    if (idx >= 0) devisList[idx].statut = 'converti';
    if (res.invoice) { invoices.unshift(res.invoice); }
    renderDevis();
    showToast('🔄 Devis converti en facture!', 'success');
  } catch(e) { showToast('❌ Erreur conversion', 'error'); }
}

function printDevis(id) {
  const dv = devisList.find(x => x.id === id);
  if (!dv) return;
  const win = window.open('', '_blank');
  win.document.write(`<html><head><title>Devis ${dv.id}</title>
    <style>body{font-family:sans-serif;padding:40px;color:#0B1F3A;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #e2e8f0;padding:8px 12px;text-align:left;}th{background:#f8fafc;font-size:11px;text-transform:uppercase;}</style>
    </head><body>
    <h2>DDS Company — Devis ${dv.id}</h2>
    <p>Client: ${dv.docName} | Date: ${dv.date}</p>
    <table><thead><tr><th>Produit</th><th>Qté</th><th>Prix HT</th><th>Total HT</th></tr></thead><tbody>
    ${(dv.items||[]).map(it => `<tr><td>${it.name||it.prodId}</td><td>${it.qty}</td><td>${(+it.price).toFixed(2)} TND</td><td>${((+it.qty)*(+it.price)).toFixed(2)} TND</td></tr>`).join('')}
    </tbody></table>
    <p style="text-align:right;margin-top:20px;"><strong>Total TTC: ${(+dv.ttc).toFixed(2)} TND</strong></p>
    </body></html>`);
  win.document.close();
  win.print();
}

// ════════════════════════════════════════
// TRANSPORTEURS
// ════════════════════════════════════════
function renderTransporteurs() {
  document.getElementById('transporteurs-table').innerHTML = transporteurs.length
    ? transporteurs.map(t => `<tr>
        <td style="font-weight:600;">${t.nom}</td>
        <td>${t.tel || '—'}</td>
        <td>${t.zone || '—'}</td>
        <td>${t.tarif ? (+t.tarif).toFixed(3) + ' TND' : '—'}</td>
        <td><span class="${+t.actif ? 'badge-payee' : 'badge-retard'}">${+t.actif ? 'Actif' : 'Inactif'}</span></td>
        <td>${t.user_nom ? `<span class="chip chip-blue" style="font-size:11px;">${t.user_nom}</span>` : '<span style="color:var(--gray-400);font-size:11px;">—</span>'}</td>
        <td>
          <div class="action-row">
            <button class="btn btn-ghost btn-xs" onclick="openTransporteurModal(${t.id})">✏️</button>
            <button class="btn btn-danger btn-xs" onclick="deleteTransporteur(${t.id})">🗑</button>
          </div>
        </td>
      </tr>`).join('')
    : '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun transporteur</td></tr>';
}

async function openTransporteurModal(id) {
  document.getElementById('trans-modal-title').textContent = id ? 'Modifier Transporteur' : 'Nouveau Transporteur';
  document.getElementById('tr-id').value = id || '';
  // Load transporteur users for linking
  const userSel = document.getElementById('tr-user');
  try {
    const tusers = await api('get_transporteur_users') || [];
    userSel.innerHTML = '<option value="">— Aucun —</option>'
      + tusers.map(u => `<option value="${u.id}">${u.name} (@${u.username})</option>`).join('');
  } catch(e) { userSel.innerHTML = '<option value="">— Aucun —</option>'; }
  if (id) {
    const t = transporteurs.find(x => +x.id === +id);
    if (t) {
      document.getElementById('tr-nom').value   = t.nom    || '';
      document.getElementById('tr-tel').value   = t.tel    || '';
      document.getElementById('tr-zone').value  = t.zone   || '';
      document.getElementById('tr-tarif').value = t.tarif  || '';
      document.getElementById('tr-actif').value = t.actif !== undefined ? (+t.actif ? '1' : '0') : '1';
      userSel.value = t.user_id || '';
    }
  } else {
    ['tr-nom','tr-tel','tr-zone','tr-tarif'].forEach(fid => document.getElementById(fid).value = '');
    document.getElementById('tr-actif').value = '1';
    userSel.value = '';
  }
  openM('modal-transporteur');
}

async function saveTransporteur() {
  const nom    = document.getElementById('tr-nom').value.trim();
  const tel    = document.getElementById('tr-tel').value;
  const zone   = document.getElementById('tr-zone').value;
  const tarif  = parseFloat(document.getElementById('tr-tarif').value) || 0;
  const actif  = parseInt(document.getElementById('tr-actif').value);
  const userId = parseInt(document.getElementById('tr-user').value) || null;
  const id     = parseInt(document.getElementById('tr-id').value) || null;
  if (!nom) { showToast('⚠️ Nom requis', 'error'); return; }
  try {
    const res = await api('save_transporteur', { id, nom, tel, zone, tarif, actif, userId });
    const entry = { id: res.id || id, nom, tel, zone, tarif, actif, user_id: userId };
    if (id) { const idx = transporteurs.findIndex(x => +x.id === +(res.id||id)); if (idx >= 0) transporteurs[idx] = entry; }
    else transporteurs.push(entry);
    closeM('modal-transporteur');
    renderTransporteurs();
    showToast(`🚚 Transporteur ${id ? 'mis à jour' : 'ajouté'}!`, 'success');
  } catch(e) { showToast('❌ Erreur sauvegarde', 'error'); }
}

async function deleteTransporteur(id) {
  if (!confirm('Supprimer ce transporteur?')) return;
  try {
    await api('delete_transporteur', { id });
    transporteurs = transporteurs.filter(t => t.id !== id);
    renderTransporteurs();
    showToast('🗑 Transporteur supprimé', 'success');
  } catch(e) { showToast('❌ Erreur suppression', 'error'); }
}

// ════════════════════════════════════════
// FOURNISSEURS
// ════════════════════════════════════════
function renderFournisseurs() {
  document.getElementById('fournisseurs-table').innerHTML = fournisseurs.length
    ? fournisseurs.map(f => `<tr>
        <td style="font-weight:600;">${f.nom}</td>
        <td>${f.contact || '—'}</td>
        <td>${f.tel || '—'}</td>
        <td>${f.email || '—'}</td>
        <td>${f.pays || '—'}</td>
        <td>
          <div class="action-row">
            <button class="btn btn-ghost btn-xs" onclick="openFournisseurModal(${f.id})">✏️</button>
            <button class="btn btn-danger btn-xs" onclick="deleteFournisseur(${f.id})">🗑</button>
          </div>
        </td>
      </tr>`).join('')
    : '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun fournisseur</td></tr>';
}

function openFournisseurModal(id) {
  document.getElementById('four-modal-title').textContent = id ? 'Modifier Fournisseur' : 'Nouveau Fournisseur';
  document.getElementById('fo-id').value = id || '';
  if (id) {
    const f = fournisseurs.find(x => x.id === id);
    if (f) {
      document.getElementById('fo-nom').value     = f.nom     || '';
      document.getElementById('fo-contact').value = f.contact || '';
      document.getElementById('fo-tel').value     = f.tel     || '';
      document.getElementById('fo-email').value   = f.email   || '';
      document.getElementById('fo-adresse').value = f.adresse || '';
      document.getElementById('fo-pays').value    = f.pays    || '';
    }
  } else {
    ['fo-nom','fo-contact','fo-tel','fo-email','fo-adresse','fo-pays'].forEach(fid => document.getElementById(fid).value = '');
  }
  openM('modal-fournisseur');
}

async function saveFournisseur() {
  const nom     = document.getElementById('fo-nom').value.trim();
  const contact = document.getElementById('fo-contact').value;
  const tel     = document.getElementById('fo-tel').value;
  const email   = document.getElementById('fo-email').value;
  const adresse = document.getElementById('fo-adresse').value;
  const pays    = document.getElementById('fo-pays').value;
  const id      = parseInt(document.getElementById('fo-id').value) || null;
  if (!nom) { showToast('⚠️ Nom requis', 'error'); return; }
  try {
    const res = await api('save_fournisseur', { id, nom, contact, tel, email, adresse, pays });
    const entry = { id: res.id || id, nom, contact, tel, email, adresse, pays };
    if (id) { const idx = fournisseurs.findIndex(x => x.id === id); if (idx >= 0) fournisseurs[idx] = entry; }
    else fournisseurs.push(entry);
    closeM('modal-fournisseur');
    renderFournisseurs();
    showToast(`🏭 Fournisseur ${id ? 'mis à jour' : 'ajouté'}!`, 'success');
  } catch(e) { showToast('❌ Erreur sauvegarde', 'error'); }
}

async function deleteFournisseur(id) {
  if (!confirm('Supprimer ce fournisseur?')) return;
  try {
    await api('delete_fournisseur', { id });
    fournisseurs = fournisseurs.filter(f => f.id !== id);
    renderFournisseurs();
    showToast('🗑 Fournisseur supprimé', 'success');
  } catch(e) { showToast('❌ Erreur suppression', 'error'); }
}

// ════════════════════════════════════════
// ACHATS
// ════════════════════════════════════════
function achatBadge(statut) {
  if (statut === 'recu')       return '<span class="badge-recu">✅ Reçu</span>';
  if (statut === 'partiel')    return '<span class="badge-partiel">⚡ Partiel</span>';
  return '<span class="badge-en_attente">⏳ En attente</span>';
}

function renderAchats() {
  document.getElementById('achats-table').innerHTML = achats.length
    ? achats.map(a => {
        const four = fournisseurs.find(f => +f.id === +a.fournisseurId);
        const trans = transporteurs.find(t => +t.id === +a.transporteurId);
        return `<tr>
          <td>${a.date || '—'}</td>
          <td style="font-weight:600;">${four ? four.nom : (a.fournisseurNom || '—')}</td>
          <td style="font-family:monospace;font-weight:700;">${a.ref || '—'}</td>
          <td style="font-weight:800;color:var(--blue);">${(+a.total || 0).toFixed(2)} TND</td>
          <td>${achatBadge(a.statut)}</td>
          <td>${trans ? trans.nom : (a.transporteurNom || '—')}</td>
          <td>
            <div class="action-row">
              <button class="btn btn-ghost btn-xs" onclick="openAchatModal(${a.id})">✏️ Voir</button>
            </div>
          </td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="7" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun achat</td></tr>';
}

let achatItems = [];

function openAchatModal(id) {
  document.getElementById('achat-modal-title').textContent = id ? 'Modifier Achat' : 'Nouvel Achat';
  document.getElementById('ac-id').value = id || '';
  document.getElementById('ac-date').value = new Date().toISOString().split('T')[0];
  document.getElementById('ac-ref').value = '';
  document.getElementById('ac-notes').value = '';
  document.getElementById('ac-statut').value = 'recu';
  // Fournisseur dropdown
  const fourSel = document.getElementById('ac-fournisseur');
  fourSel.innerHTML = '<option value="">— Choisir —</option>'
    + fournisseurs.map(f => `<option value="${f.id}">${f.nom}</option>`).join('');
  // Transporteur dropdown
  const transSel = document.getElementById('ac-transporteur');
  transSel.innerHTML = '<option value="">— Aucun —</option>'
    + transporteurs.filter(t => +t.actif).map(t => `<option value="${t.id}">${t.nom}</option>`).join('');
  if (id) {
    const a = achats.find(x => x.id === id);
    if (a) {
      fourSel.value = a.fournisseurId || '';
      transSel.value = a.transporteurId || '';
      document.getElementById('ac-ref').value    = a.ref    || '';
      document.getElementById('ac-date').value   = a.date   || '';
      document.getElementById('ac-statut').value = a.statut || 'recu';
      document.getElementById('ac-notes').value  = a.notes  || '';
      achatItems = (a.items || []).map(it => ({ ...it }));
    }
  } else {
    achatItems = [{ prodId: '', qty: 1, prix: 0 }];
  }
  renderAchatItems();
  openM('modal-achat');
}

function renderAchatItems() {
  document.getElementById('ac-items').innerHTML = achatItems.map((item, i) => `
    <div class="achat-item-row">
      <select class="finput" style="flex:2;" onchange="achatItemChange(${i},'prod',this.value)">
        <option value="">— Produit —</option>
        ${DDS_PRODUCTS.map(p => `<option value="${p.id}" ${+item.prodId === p.id ? 'selected' : ''}>${p.name}</option>`).join('')}
      </select>
      <input class="finput" type="number" min="1" value="${item.qty}" style="width:70px;text-align:center;" onchange="achatItemChange(${i},'qty',this.value)" placeholder="Qté">
      <input class="finput" type="number" min="0" step="0.01" value="${item.prix}" style="width:110px;" onchange="achatItemChange(${i},'prix',this.value)" placeholder="Prix unit.">
      <span style="min-width:90px;text-align:right;font-weight:700;font-size:13px;">${((+item.qty)*(+item.prix)).toFixed(2)} TND</span>
      <button class="btn btn-danger btn-xs" onclick="removeAchatItem(${i})">✕</button>
    </div>`).join('');
  updateAchatTotal();
}

function achatItemChange(i, field, val) {
  if (field === 'prod') { achatItems[i].prodId = +val || ''; }
  else if (field === 'qty')  { achatItems[i].qty  = parseInt(val)   || 1; }
  else if (field === 'prix') { achatItems[i].prix = parseFloat(val) || 0; }
  renderAchatItems();
}

function addAchatItem() {
  achatItems.push({ prodId: '', qty: 1, prix: 0 });
  renderAchatItems();
}

function removeAchatItem(i) {
  achatItems.splice(i, 1);
  renderAchatItems();
}

function updateAchatTotal() {
  const total = achatItems.reduce((s, it) => s + (+it.qty) * (+it.prix), 0);
  document.getElementById('ac-total').textContent = total.toFixed(2) + ' TND';
  return total;
}

async function saveAchat() {
  const fournisseurId  = parseInt(document.getElementById('ac-fournisseur').value) || null;
  const transporteurId = parseInt(document.getElementById('ac-transporteur').value) || null;
  const ref    = document.getElementById('ac-ref').value.trim();
  const date   = document.getElementById('ac-date').value;
  const statut = document.getElementById('ac-statut').value;
  const notes  = document.getElementById('ac-notes').value;
  const id     = parseInt(document.getElementById('ac-id').value) || null;
  if (!fournisseurId) { showToast('⚠️ Sélectionnez un fournisseur', 'error'); return; }
  if (!ref)           { showToast('⚠️ Référence bon requise', 'error'); return; }
  const validItems = achatItems.filter(it => it.prodId && it.qty > 0);
  const total = updateAchatTotal();
  try {
    const res = await api('save_achat', { id, fournisseurId, transporteurId, ref, date, statut, notes, items: validItems, total });
    const four = fournisseurs.find(f => +f.id === fournisseurId);
    const entry = { id: res.id || id, fournisseurId, fournisseurNom: four?.nom || '', transporteurId, ref, date, statut, notes, items: validItems, total };
    if (id) { const idx = achats.findIndex(x => x.id === id); if (idx >= 0) achats[idx] = entry; }
    else achats.unshift(entry);
    // If statut = recu, update local stock
    if (statut === 'recu') {
      validItems.forEach(it => { if (stock[it.prodId] !== undefined) stock[it.prodId] = (stock[it.prodId] || 0) + (+it.qty); });
      renderStock();
    }
    closeM('modal-achat');
    renderAchats();
    showToast(`🛒 Achat ${id ? 'mis à jour' : 'enregistré'}!`, 'success');
  } catch(e) { showToast('❌ Erreur sauvegarde achat', 'error'); }
}

// ════════════════════════════════════════
// FINANCE
// ════════════════════════════════════════
async function loadFinance() {
  const tbody1 = document.getElementById('fin-monthly-table');
  const tbody2 = document.getElementById('fin-top-docs-table');
  // Set KPIs from local data
  const totalVentes    = invoices.reduce((s, inv) => s + +(inv.ttc || 0), 0);
  const totalEncaisse  = paiements.reduce((s, p) => s + +(p.montant || 0), 0);
  const totalImpaye    = Math.max(0, totalVentes - totalEncaisse);
  const totalAchats    = achats.reduce((s, a) => s + +(a.total || 0), 0);
  const benefice       = totalEncaisse - totalAchats;
  document.getElementById('fin-ventes').textContent   = totalVentes.toFixed(2)   + ' TND';
  document.getElementById('fin-encaisse').textContent = totalEncaisse.toFixed(2) + ' TND';
  document.getElementById('fin-impaye').textContent   = totalImpaye.toFixed(2)   + ' TND';
  document.getElementById('fin-achats').textContent   = totalAchats.toFixed(2)   + ' TND';
  document.getElementById('fin-benefice').textContent = benefice.toFixed(2)      + ' TND';

  try {
    const data = await api('get_finance');
    financeData = data || {};
    // Monthly table
    const monthly = financeData.monthly || buildMonthlyFromLocal();
    tbody1.innerHTML = monthly.map(m => `<tr>
      <td style="font-weight:600;">${m.mois}</td>
      <td>${(+(m.facture||m.total) || 0).toFixed(2)} TND</td>
      <td style="color:var(--green);font-weight:700;">${(+(m.encaisse||m.paye) || 0).toFixed(2)} TND</td>
    </tr>`).join('') || '<tr><td colspan="3" style="text-align:center;padding:20px;color:var(--gray-400);">Aucune donnée</td></tr>';
    // Top doctors
    const topDocs = financeData.topDocs || financeData.top_docs || buildTopDocsFromLocal();
    tbody2.innerHTML = topDocs.map((td, i) => `<tr>
      <td><span style="font-weight:800;color:var(--blue);margin-right:6px;">#${i+1}</span>${td.docName||td.doc_name}</td>
      <td style="font-weight:700;">${(+(td.ca||td.total) || 0).toFixed(2)} TND</td>
      <td><span class="chip chip-blue">${td.count||td.nbFactures||0}</span></td>
    </tr>`).join('') || '<tr><td colspan="3" style="text-align:center;padding:20px;color:var(--gray-400);">Aucune donnée</td></tr>';
  } catch(e) {
    // Fallback to local computation
    const monthly = buildMonthlyFromLocal();
    tbody1.innerHTML = monthly.map(m => `<tr>
      <td style="font-weight:600;">${m.mois}</td>
      <td>${(+(m.facture||m.total) || 0).toFixed(2)} TND</td>
      <td style="color:var(--green);font-weight:700;">${(+(m.encaisse||m.paye) || 0).toFixed(2)} TND</td>
    </tr>`).join('') || '<tr><td colspan="3" style="text-align:center;padding:20px;color:var(--gray-400);">Données non disponibles</td></tr>';
    const topDocs = buildTopDocsFromLocal();
    tbody2.innerHTML = topDocs.map((td, i) => `<tr>
      <td><span style="font-weight:800;color:var(--blue);margin-right:6px;">#${i+1}</span>${td.docName||td.doc_name}</td>
      <td style="font-weight:700;">${(+(td.ca||td.total) || 0).toFixed(2)} TND</td>
      <td><span class="chip chip-blue">${td.count||0}</span></td>
    </tr>`).join('');
  }
}

function buildMonthlyFromLocal() {
  const months = {};
  const now = new Date();
  for (let i = 5; i >= 0; i--) {
    const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
    const key = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}`;
    const lbl = d.toLocaleDateString('fr-FR', { month: 'short', year: 'numeric' });
    months[key] = { mois: lbl, facture: 0, encaisse: 0 };
  }
  invoices.forEach(inv => {
    const key = (inv.date || '').substring(0, 7);
    if (months[key]) months[key].facture += +(inv.ttc || 0);
  });
  paiements.forEach(p => {
    const key = (p.date || '').substring(0, 7);
    if (months[key]) months[key].encaisse += +(p.montant || 0);
  });
  return Object.values(months);
}

function buildTopDocsFromLocal() {
  const docCA = {};
  invoices.forEach(inv => {
    const k = inv.docId || inv.docName;
    if (!docCA[k]) docCA[k] = { docName: inv.docName, ca: 0, count: 0 };
    docCA[k].ca    += +(inv.ttc || 0);
    docCA[k].count += 1;
  });
  return Object.values(docCA).sort((a,b) => b.ca - a.ca).slice(0, 5);
}

// ════════════════════════════════════════
// AUDIT LOGS
// ════════════════════════════════════════
async function loadAuditLogs(reset) {
  if (reset) { auditOffset = 0; auditLogs = []; }
  const btn = document.getElementById('audit-load-more');
  try {
    const res = await api('get_audit_logs') || [];
    auditLogs = res;
    renderAuditTable();
    if (btn) btn.style.display = res.length < 50 ? 'none' : 'block';
  } catch(e) {
    document.getElementById('audit-table').innerHTML = '<tr><td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400);">Données non disponibles</td></tr>';
    if (btn) btn.style.display = 'none';
  }
}

async function loadMoreAudit() {
  auditOffset += 50;
  try {
    const res = await api('get_audit_logs', { offset: auditOffset, filter: auditFilter }) || [];
    auditLogs = auditLogs.concat(res);
    renderAuditTable();
    if (res.length < 50) document.getElementById('audit-load-more').style.display = 'none';
  } catch(e) {}
}

function filterAudit(f, btn) {
  auditFilter = f;
  document.querySelectorAll('#page-audit .ftab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  const filtered = f === 'all' ? auditLogs : auditLogs.filter(l => l.action === f);
  renderAuditRows(filtered);
}

function renderAuditTable() {
  const filtered = auditFilter === 'all' ? auditLogs : auditLogs.filter(l => l.action === auditFilter);
  renderAuditRows(filtered);
}

function renderAuditRows(rows) {
  const actionClass = { create: 'audit-create', update: 'audit-update', delete: 'audit-delete', login: 'audit-login' };
  document.getElementById('audit-table').innerHTML = rows.length
    ? rows.map(l => `<tr>
        <td style="font-family:monospace;font-size:12px;">${l.created_at || l.date || '—'}</td>
        <td>${l.user || l.username || '—'}</td>
        <td><span class="audit-action ${actionClass[l.action] || ''}">${l.action || '—'}</span></td>
        <td>${l.entity || '—'}</td>
        <td style="font-size:12px;color:var(--gray-600);max-width:300px;">${l.details || '—'}</td>
      </tr>`).join('')
    : '<tr><td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun log</td></tr>';
}

// ════════════════════════════════════════
// BLOCK / UNBLOCK DOCTOR
// ════════════════════════════════════════
async function toggleBlockDoctor() {
  if (!currentDocId) return;
  const d = doctors.find(x => x.id === currentDocId);
  if (!d) return;
  const willBlock = !d.bloque;
  const action = willBlock ? 'Bloquer' : 'Débloquer';
  if (!confirm(`${action} Dr. ${d.fn} ${d.ln}?`)) return;
  try {
    await api('toggle_doctor_block', { docId: currentDocId, bloque: +willBlock });
    d.bloque = willBlock;
    const btn = document.getElementById('doc-block-btn');
    btn.textContent = willBlock ? '🔓 Débloquer' : '🔒 Bloquer';
    btn.className   = willBlock ? 'btn btn-ghost btn-sm' : 'btn btn-danger btn-sm';
    renderDoctors();
    showToast(`${willBlock ? '🔒 Dentiste bloqué' : '🔓 Dentiste débloqué'}`, willBlock ? 'error' : 'success');
  } catch(e) { showToast('❌ Erreur', 'error'); }
}

// Patch openDocDetail to show block status
const _origOpenDocDetail = openDocDetail;
openDocDetail = function(id) {
  _origOpenDocDetail(id);
  const d = doctors.find(x => x.id === id);
  const btn = document.getElementById('doc-block-btn');
  if (btn && d) {
    btn.textContent = d.bloque ? '🔓 Débloquer' : '🔒 Bloquer';
    btn.className   = d.bloque ? 'btn btn-ghost btn-sm' : 'btn btn-danger btn-sm';
  }
};

// ════════════════════════════════════════
// LOGOUT (override duplicate from inline)
// ════════════════════════════════════════
// Already defined in dds-stock.js — no override needed
</script>
</body>
</html>
