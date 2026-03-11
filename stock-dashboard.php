<?php
// ════════════════════════════════════════
// DDS — Stock Manager Dashboard
// ════════════════════════════════════════
require_once 'auth.php';
requireRole(['stock', 'admin']);

$user     = sessionUser();
$initials = userInitials();
$roleLbl  = roleLabel();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DDS — Stock Manager</title>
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
  .alert-row { display: flex; align-items: center; gap: 12px; padding: 12px 18px; border-bottom: 1px solid var(--gray-100); }
  .alert-row:last-child { border-bottom: none; }
  .alert-prod { flex: 1; font-size: 13px; font-weight: 600; color: var(--gray-900); }
  .alert-cat  { font-size: 11px; color: var(--gray-400); margin-top: 2px; }

  /* Achats / achat items */
  .achat-items-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  .achat-items-table th { font-size: 11px; color: var(--gray-500); font-weight: 600; text-align: left; padding: 6px 8px; border-bottom: 1px solid var(--gray-200); }
  .achat-items-table td { padding: 7px 8px; font-size: 12px; border-bottom: 1px solid var(--gray-100); vertical-align: middle; }
  .achat-items-table tr:last-child td { border-bottom: none; }
  .achat-item-remove { background: none; border: none; color: #ef4444; cursor: pointer; font-size: 16px; padding: 0 4px; line-height: 1; }
  .achat-total-row { display: flex; justify-content: flex-end; gap: 12px; align-items: center; padding: 10px 0 0; border-top: 2px solid var(--gray-200); margin-top: 8px; font-size: 14px; font-weight: 700; color: var(--blue); }

  /* Payment badge */
  .pay-payee   { background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .pay-attente { background: #fef9c3; color: #854d0e; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .pay-retard  { background: #fef2f2; color: #dc2626; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }

  /* Livraisons status badge */
  .liv-encours { background: #dbeafe; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .liv-livre   { background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .liv-retour  { background: #fef2f2; color: #dc2626; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }

  /* Achat statut badge */
  .ach-recu    { background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .ach-partiel { background: #fef9c3; color: #854d0e; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .ach-attente { background: #f1f5f9; color: #475569; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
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
        <div class="sb-tagline">Gestion de Stock</div>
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
    <button class="nav-btn" onclick="goPage('history',this)"><span class="ico">📋</span>Historique</button>
    <button class="nav-btn" onclick="goPage('invoices',this)"><span class="ico">🧾</span>Factures</button>
    <div class="sb-section">Approvisionnement</div>
    <button class="nav-btn" onclick="goPage('achats',this)"><span class="ico">📫</span>Achats / Réceptions</button>
    <button class="nav-btn" onclick="goPage('livraisons',this)"><span class="ico">🚚</span>Livraisons</button>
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
      <div class="page-sub">Gestion du stock physique DDS</div>
    </div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="goPage('dispatch',document.querySelectorAll('.nav-btn')[3])">🚀 Envoyer des Produits</button>
    </div>
  </div>
  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon blue">📦</div><span class="chip chip-blue">Catalogue</span></div>
      <div class="kpi-val" id="kpi-total">—</div>
      <div class="kpi-lbl">Produits en catalogue</div>
    </div>
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon green">🦷</div><span class="chip chip-green">Actifs</span></div>
      <div class="kpi-val" id="kpi-docs">—</div>
      <div class="kpi-lbl">Dentistes enregistrés</div>
    </div>
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon amber">⚠️</div><span class="chip chip-amber">Alerte</span></div>
      <div class="kpi-val" id="kpi-low">—</div>
      <div class="kpi-lbl">Produits stock bas (≤3)</div>
    </div>
    <div class="kpi">
      <div class="kpi-top"><div class="kpi-icon red">🚫</div><span class="chip chip-red">Rupture</span></div>
      <div class="kpi-val" id="kpi-empty">—</div>
      <div class="kpi-lbl">Produits épuisés</div>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 320px;gap:18px;">
    <div class="panel">
      <div class="panel-head">
        <div class="panel-title">⚠️ Alertes Stock Bas</div>
        <button class="btn btn-ghost btn-sm" onclick="goPage('stock', document.querySelectorAll('.nav-btn')[1])">Voir tout →</button>
      </div>
      <div id="low-stock-list"></div>
    </div>
    <div class="panel" style="align-self:start;">
      <div class="panel-head"><div class="panel-title">🦷 Derniers Dentistes</div></div>
      <div id="dash-docs-list" style="padding:4px 0;"></div>
    </div>
  </div>
</div>

<!-- ══════════ STOCK ══════════ -->
<div id="page-stock" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Stock DDS</div><div class="page-sub" id="stock-sub">Catalogue complet</div></div>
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
        <option>Kits Chirurgicaux</option><option>Implants</option><option>Piliers</option><option>Transferts &amp; Analogues</option>
      </select>
      <select class="fsel" id="s-status" onchange="filterStock()">
        <option value="">Tous statuts</option>
        <option value="ok">Stock OK</option><option value="low">Stock Bas</option><option value="empty">Épuisé</option>
      </select>
    </div>
    <table>
      <thead><tr><th>Produit</th><th>Catégorie</th><th>Prix DDS (TND)</th><th>Stock</th><th>Statut</th><th>Action</th></tr></thead>
      <tbody id="stock-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ DOCTORS ══════════ -->
<div id="page-doctors" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Mes Dentistes</div><div class="page-sub">Liste des clients DDS</div></div>
    <div class="topbar-right">
      <div class="srch" style="width:260px;"><span class="srch-ico">🔍</span><input type="text" placeholder="Rechercher..." id="doc-search" oninput="filterDoctors()"></div>
    </div>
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
        <button class="btn btn-success" style="width:100%;justify-content:center;" onclick="confirmDispatch()" id="dispatch-confirm-btn" disabled>✅ Confirmer &amp; Générer Facture</button>
      </div>
    </div>
  </div>
</div>

<!-- ══════════ HISTORY ══════════ -->
<div id="page-history" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Historique</div><div class="page-sub">Tous les mouvements de dispatch</div></div>
  </div>
  <div class="panel">
    <div id="history-list" style="max-height:72vh;overflow-y:auto;"></div>
  </div>
</div>

<!-- ══════════ FACTURES ══════════ -->
<div id="page-invoices" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Factures</div><div class="page-sub">Toutes les factures générées</div></div>
  </div>
  <div class="panel">
    <table>
      <thead><tr><th>N° Facture</th><th>Dentiste</th><th>Date</th><th>Produits</th><th>Total HT</th><th>TVA 19%</th><th>Total TTC</th><th>Paiement</th><th>Actions</th></tr></thead>
      <tbody id="inv-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ ACHATS / BONS DE RÉCEPTION ══════════ -->
<div id="page-achats" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Achats / Bons de Réception</div><div class="page-sub">Suivi des approvisionnements fournisseurs</div></div>
    <div class="topbar-right">
      <button class="btn btn-primary" onclick="openAchatModal()">+ Nouvel achat</button>
    </div>
  </div>
  <div class="panel">
    <table>
      <thead>
        <tr>
          <th>Date</th><th>Fournisseur</th><th>Réf. Bon</th><th>Produits</th><th>Total</th><th>Statut</th><th>Transporteur</th><th>Actions</th>
        </tr>
      </thead>
      <tbody id="achats-table"></tbody>
    </table>
  </div>
</div>

<!-- ══════════ LIVRAISONS ══════════ -->
<div id="page-livraisons" style="display:none;">
  <div class="topbar">
    <div><div class="page-title">Livraisons</div><div class="page-sub">Suivi des livraisons et expéditions</div></div>
  </div>
  <div class="panel">
    <table>
      <thead>
        <tr>
          <th>Type</th><th>Référence</th><th>Transporteur</th><th>Statut</th><th>Date</th><th>Actions</th>
        </tr>
      </thead>
      <tbody id="livraisons-table"></tbody>
    </table>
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
    <div style="padding:0 20px 14px;background:var(--blue-light);margin:0 20px 16px;border-radius:10px;font-size:12px;color:var(--gray-600);">
      💡 Pour un bon de réception complet avec fournisseur et transporteur, utilisez la section <strong>Achats / Réceptions</strong>.
    </div>
    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-stock')">Annuler</button>
      <button class="btn btn-primary" onclick="saveStockEntry()">✅ Confirmer</button>
    </div>
  </div>
</div>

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
      <button class="tab active" onclick="docTab('offer',this)">🎁 Offre Active</button>
      <button class="tab" onclick="docTab('history',this)">📋 Historique</button>
    </div>
    <div id="ddd-offer"></div>
    <div id="ddd-history" style="display:none;"></div>
    <div class="mfoot no-print">
      <button class="btn btn-ghost" onclick="closeM('modal-doc-detail')">Fermer</button>
      <button class="btn btn-primary" onclick="closeM('modal-doc-detail');goPage('dispatch',document.querySelectorAll('.nav-btn')[3]);preselectDoc()">🚀 Envoyer Produits</button>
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
      <button class="btn btn-primary" onclick="window.print()">🖨 Imprimer / PDF</button>
    </div>
  </div>
</div>

<!-- ══ MODAL: NOUVEL ACHAT ══ -->
<div class="backdrop" id="modal-achat">
  <div class="modal modal-xl">
    <div class="modal-head">
      <div class="modal-title">📫 Nouvel Achat / Bon de Réception</div>
      <button class="modal-x" onclick="closeM('modal-achat')">✕</button>
    </div>
    <div class="fgrid" style="grid-template-columns:1fr 1fr;">
      <div class="fg">
        <div class="flabel">Fournisseur *</div>
        <input class="finput" id="ac-fournisseur" list="ac-fournisseur-list" placeholder="Nom du fournisseur">
        <datalist id="ac-fournisseur-list"></datalist>
      </div>
      <div class="fg">
        <div class="flabel">Référence bon de livraison</div>
        <input class="finput" id="ac-ref" placeholder="ex: BL-2024-001">
      </div>
      <div class="fg">
        <div class="flabel">Date achat *</div>
        <input class="finput" type="date" id="ac-date">
      </div>
      <div class="fg">
        <div class="flabel">Statut</div>
        <select class="finput" id="ac-statut">
          <option value="recu">Reçu</option>
          <option value="partiel">Partiel</option>
          <option value="attente">En attente</option>
        </select>
      </div>
      <div class="fg full">
        <div class="flabel">Transporteur</div>
        <input class="finput" id="ac-transporteur" list="ac-transporteur-list" placeholder="Nom du transporteur">
        <datalist id="ac-transporteur-list"></datalist>
      </div>
    </div>

    <div style="margin:16px 0 8px;">
      <div style="font-size:12px;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:10px;">Produits commandés</div>
      <table class="achat-items-table" id="ac-items-wrap">
        <thead>
          <tr>
            <th style="width:40%;">Produit</th>
            <th style="width:15%;">Quantité</th>
            <th style="width:20%;">Prix unitaire (TND)</th>
            <th style="width:18%;">Total ligne</th>
            <th style="width:7%;"></th>
          </tr>
        </thead>
        <tbody id="ac-items-body"></tbody>
      </table>
      <button class="btn btn-ghost btn-sm" style="margin-top:10px;" onclick="addAchatItem()">+ Ajouter un produit</button>
    </div>

    <div class="achat-total-row">
      <span style="font-size:13px;color:var(--gray-600);font-weight:500;">Total commande:</span>
      <span id="ac-total-display">0.00 TND</span>
    </div>

    <div class="fg" style="margin-top:12px;">
      <div class="flabel">Notes</div>
      <textarea class="finput" id="ac-notes" rows="2" style="resize:vertical;" placeholder="Observations, conditions, etc."></textarea>
    </div>

    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-achat')">Annuler</button>
      <button class="btn btn-primary" onclick="saveAchat()">💾 Enregistrer</button>
    </div>
  </div>
</div>

<!-- ══ MODAL: ENREGISTRER PAIEMENT ══ -->
<div class="backdrop" id="modal-paiement">
  <div class="modal modal-sm">
    <div class="modal-head">
      <div class="modal-title">💳 Enregistrer un Paiement</div>
      <button class="modal-x" onclick="closeM('modal-paiement')">✕</button>
    </div>
    <div class="fgrid" style="grid-template-columns:1fr;">
      <div class="fg">
        <div class="flabel">N° Facture</div>
        <input class="finput" id="pay-inv-id" readonly style="background:var(--gray-100);color:var(--gray-500);">
      </div>
      <div class="fg">
        <div class="flabel">Montant à encaisser (TND)</div>
        <input class="finput" type="number" id="pay-montant" min="0" step="0.01" placeholder="0.00">
      </div>
      <div class="fg">
        <div class="flabel">Date paiement</div>
        <input class="finput" type="date" id="pay-date">
      </div>
      <div class="fg">
        <div class="flabel">Mode de paiement</div>
        <select class="finput" id="pay-mode">
          <option value="especes">Espèces</option>
          <option value="cheque">Chèque</option>
          <option value="virement">Virement</option>
          <option value="carte">Carte</option>
        </select>
      </div>
      <div class="fg">
        <div class="flabel">Notes</div>
        <textarea class="finput" id="pay-notes" rows="2" style="resize:vertical;" placeholder="Référence chèque, banque, etc."></textarea>
      </div>
    </div>
    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-paiement')">Annuler</button>
      <button class="btn btn-success" onclick="savePaiement()">✅ Encaisser</button>
    </div>
  </div>
</div>

<!-- ══ MODAL: MISE À JOUR STATUT LIVRAISON ══ -->
<div class="backdrop" id="modal-livraison-statut">
  <div class="modal modal-sm">
    <div class="modal-head">
      <div class="modal-title">🚚 Mettre à jour la livraison</div>
      <button class="modal-x" onclick="closeM('modal-livraison-statut')">✕</button>
    </div>
    <div class="fgrid" style="grid-template-columns:1fr;">
      <div class="fg">
        <div class="flabel">Référence</div>
        <input class="finput" id="lv-ref" readonly style="background:var(--gray-100);color:var(--gray-500);">
      </div>
      <div class="fg">
        <div class="flabel">Nouveau statut</div>
        <select class="finput" id="lv-statut">
          <option value="en_cours">En cours</option>
          <option value="livre">Livré</option>
          <option value="retourne">Retourné</option>
        </select>
      </div>
      <div class="fg">
        <div class="flabel">Notes</div>
        <textarea class="finput" id="lv-notes" rows="2" style="resize:vertical;" placeholder="Détails de la livraison..."></textarea>
      </div>
    </div>
    <div class="mfoot">
      <button class="btn btn-ghost" onclick="closeM('modal-livraison-statut')">Annuler</button>
      <button class="btn btn-primary" onclick="saveLivraisonStatut()">💾 Mettre à jour</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"><span id="toast-ico">✅</span><span id="toast-msg">OK</span></div>

<script>
const API_URL = 'api.php';

let products    = [];
let stockQty    = {};
let historyData = [];
let doctors     = [];
let invoices    = [];
let currentDocId = null;

// New state variables
let transporteurs = [];
let fournisseurs  = [];
let achats        = [];
let livraisons    = [];

// Tracks invoice being paid
let currentPayInvId = null;
// Tracks livraison being updated
let currentLivraisonId = null;

// ── API Helper ──────────────────────────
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
    dashboard:  renderDashboard,
    stock:      renderStockPage,
    doctors:    renderDoctors,
    dispatch:   renderDispatch,
    history:    renderHistory,
    invoices:   renderInvoices,
    achats:     renderAchats,
    livraisons: renderLivraisons,
  };
  if (renders[page]) renders[page]();
}

// ── Stock Status ─────────────────────────
function getStockStatus(qty) {
  if (qty <= 0) return { label: 'Épuisé',    cls: 'chip-red'   };
  if (qty <= 3) return { label: 'Stock Bas', cls: 'chip-amber' };
  return              { label: 'En Stock',   cls: 'chip-green' };
}

// ── Dashboard ────────────────────────────
function renderDashboard() {
  document.getElementById('kpi-total').textContent = products.length;
  document.getElementById('kpi-docs').textContent  = doctors.length;

  const lowArr   = products.filter(p => { const q = stockQty[p.id] || 0; return q > 0 && q <= 3; });
  const emptyArr = products.filter(p => (stockQty[p.id] || 0) <= 0);
  document.getElementById('kpi-low').textContent   = lowArr.length;
  document.getElementById('kpi-empty').textContent = emptyArr.length;

  // Low stock alerts
  const alerts = [...emptyArr, ...lowArr].slice(0, 15);
  const list   = document.getElementById('low-stock-list');
  if (!alerts.length) {
    list.innerHTML = '<div style="text-align:center;padding:40px;color:var(--gray-400);">✅ Tous les stocks sont OK!</div>';
  } else {
    list.innerHTML = alerts.map(p => {
      const qty = stockQty[p.id] || 0;
      const st  = getStockStatus(qty);
      return `<div class="alert-row">
        <div class="prod-thumb" style="width:36px;height:36px;flex-shrink:0;">
          <img src="${p.img}" onerror="this.style.display='none'" style="width:100%;height:100%;object-fit:contain;">
        </div>
        <div class="alert-prod">
          <div>${p.name}</div><div class="alert-cat">${p.cat}</div>
        </div>
        <span class="qty-num" style="font-size:18px;">${qty}</span>
        <span class="chip ${st.cls}">${st.label}</span>
        <button class="btn btn-ghost btn-xs" onclick="quickAddStock(${p.id})">+ Stock</button>
      </div>`;
    }).join('');
  }

  // Last doctors
  document.getElementById('dash-docs-list').innerHTML = doctors.slice(0, 5).map(d => `
    <div style="display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:1px solid var(--gray-100);cursor:pointer;" onclick="openDocDetail(${d.id})">
      <div class="sb-avatar" style="width:30px;height:30px;font-size:11px;">${d.fn[0]}${d.ln[0]}</div>
      <div style="flex:1;font-size:13px;font-weight:600;">Dr. ${d.fn} ${d.ln}</div>
      <div style="font-size:11px;color:var(--gray-400);">${d.city}</div>
    </div>`).join('') || '<div style="padding:16px 18px;font-size:13px;color:var(--gray-400);">Aucun dentiste</div>';
}

// ── Stock Page ───────────────────────────
function renderStockPage(list) {
  const data = list || products;
  document.getElementById('stock-sub').textContent = `${data.length} produits`;
  document.getElementById('stock-table').innerHTML = data.map(p => {
    const qty = stockQty[p.id] || 0;
    const st  = getStockStatus(qty);
    return `<tr>
      <td><div class="prod-cell">
        <div class="prod-thumb"><img src="${p.img}" onerror="this.style.display='none'"></div>
        <div><div class="prod-name">${p.name}</div><div class="prod-cat">#${p.id}</div></div>
      </div></td>
      <td><span class="chip chip-blue" style="font-size:11px;">${p.cat}</span></td>
      <td><span class="price-cell">${(+p.price).toLocaleString('fr-TN')} TND</span></td>
      <td><span class="qty-num">${qty}</span></td>
      <td><span class="chip ${st.cls}">${st.label}</span></td>
      <td><button class="btn btn-ghost btn-xs" onclick="quickAddStock(${p.id})">+ Stock</button></td>
    </tr>`;
  }).join('');
}

function filterStock() {
  const q   = document.getElementById('s-search').value.toLowerCase();
  const cat = document.getElementById('s-cat').value;
  const st  = document.getElementById('s-status').value;
  const filtered = products.filter(p => {
    const qty    = stockQty[p.id] || 0;
    const status = qty <= 0 ? 'empty' : qty <= 3 ? 'low' : 'ok';
    return (!q || p.name.toLowerCase().includes(q)) && (!cat || p.cat === cat) && (!st || status === st);
  });
  renderStockPage(filtered);
}

// ── Doctors ───────────────────────────────
function renderDoctors(list) {
  const data = list || doctors;
  const grid = document.getElementById('doctors-grid');
  if (!data.length) {
    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:60px;color:var(--gray-400);">
      <div style="font-size:48px;margin-bottom:12px;">🦷</div>
      <div style="font-size:16px;font-weight:600;">Aucun dentiste enregistré</div>
    </div>`;
    return;
  }
  grid.innerHTML = data.map((d, i) => {
    const offerCount = d.offer.length;
    const offerTotal = d.offer.reduce((s, o) => s + o.qty, 0);
    const remTotal   = d.offer.reduce((s, o) => s + o.remaining, 0);
    return `<div class="doc-card" style="animation-delay:${i * .07}s" onclick="openDocDetail(${d.id})">
      <div class="doc-card-head">
        <div class="doc-avatar">${d.fn[0]}${d.ln[0]}</div>
        <div><div class="doc-name">Dr. ${d.fn} ${d.ln}</div><div class="doc-loc">📍 ${d.city} · ${d.clinic}</div></div>
      </div>
      <div class="doc-stats">
        <div class="doc-stat"><div class="doc-stat-val" style="color:var(--blue);">${offerCount}</div><div class="doc-stat-lbl">Produits offre</div></div>
        <div class="doc-stat"><div class="doc-stat-val" style="color:var(--green);">${remTotal}</div><div class="doc-stat-lbl">Restants</div></div>
        <div class="doc-stat"><div class="doc-stat-val" style="color:var(--amber);">${invoices.filter(inv => inv.docId === d.id).length}</div><div class="doc-stat-lbl">Factures</div></div>
      </div>
    </div>`;
  }).join('');
}

function filterDoctors() {
  const q = document.getElementById('doc-search').value.toLowerCase();
  renderDoctors(doctors.filter(d => `${d.fn} ${d.ln} ${d.city} ${d.clinic}`.toLowerCase().includes(q)));
}

function openDocDetail(id) {
  currentDocId = id;
  const d = doctors.find(x => x.id === id);
  document.getElementById('ddd-title').textContent = `Dr. ${d.fn} ${d.ln}`;
  document.getElementById('ddd-sub').textContent   = `${d.clinic} · ${d.city} · ${d.tel}`;

  // Offre
  document.getElementById('ddd-offer').innerHTML = d.offer.length
    ? `<div style="margin-bottom:12px;">
        <div style="font-size:12px;color:var(--gray-600);background:var(--blue-light);padding:10px 14px;border-radius:9px;">
          ✅ Produits à <strong>0 TND</strong> (inclus dans l'offre) · Autres produits au tarif normal DDS
        </div>
      </div>
      ${d.offer.map(o => {
        const p   = products.find(x => x.id === o.prodId);
        const rem = o.remaining ?? o.qty;
        const pct = Math.round((rem / o.qty) * 100);
        return `<div class="offer-item">
          <div style="flex:1;">
            <div style="font-size:13px;font-weight:600;">${p?.name}</div>
            <div style="font-size:11px;color:var(--gray-400);margin-top:3px;">
              Offre initiale: ${o.qty} unités · Restant: <strong style="color:${rem > 0 ? 'var(--green)' : 'var(--red)'};">${rem}</strong>
            </div>
            <div style="margin-top:6px;height:4px;background:var(--gray-200);border-radius:4px;overflow:hidden;">
              <div style="width:${pct}%;height:100%;background:${rem > 0 ? 'var(--green)' : 'var(--red)'};border-radius:4px;transition:width .4s;"></div>
            </div>
          </div>
          <span class="price-tag price-free">0 TND</span>
        </div>`;
      }).join('')}
      <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--gray-100);">
        <div style="font-size:12px;color:var(--gray-400);">Tous les autres produits sont facturés au tarif normal DDS.</div>
      </div>`
    : `<div style="text-align:center;padding:30px;color:var(--gray-400);">Ce dentiste n'a pas d'offre spéciale.</div>`;

  // Historique
  const docHist = historyData.filter(h => h.docId === d.id);
  document.getElementById('ddd-history').innerHTML = docHist.length
    ? docHist.map(h => `<div class="hist-item">
        <div class="hist-dot out">📤</div>
        <div class="hist-main"><div class="hist-title">${h.items.length} produit(s) envoyé(s)</div>
          <div class="hist-sub">${h.items.map(i => i.name + '×' + i.qty).join(', ')}</div></div>
        <div><div class="hist-time">${h.time}</div>
          <div style="font-size:12px;font-weight:700;color:var(--blue);margin-top:3px;">${(+h.total).toFixed(2)} TND TTC</div></div>
      </div>`).join('')
    : '<div style="text-align:center;padding:30px;color:var(--gray-400);">Aucune livraison pour ce dentiste.</div>';

  docTab('offer', document.querySelector('#modal-doc-detail .tab'));
  openM('modal-doc-detail');
}

function docTab(tab, btn) {
  document.querySelectorAll('#modal-doc-detail .tab').forEach(t => t.classList.remove('active'));
  if (btn) btn.classList.add('active');
  document.getElementById('ddd-offer').style.display   = tab === 'offer'   ? 'block' : 'none';
  document.getElementById('ddd-history').style.display = tab === 'history' ? 'block' : 'none';
}

// ── Dispatch ──────────────────────────────
function renderDispatch() {
  const sel = document.getElementById('dispatch-doc');
  sel.innerHTML = '<option value="">— Sélectionner un dentiste —</option>'
    + doctors.map(d => `<option value="${d.id}">Dr. ${d.fn} ${d.ln} · ${d.city}</option>`).join('');
}

function preselectDoc() {
  if (currentDocId) {
    document.getElementById('dispatch-doc').value = currentDocId;
    loadDispatch();
  }
}

function loadDispatch() {
  const docId = parseInt(document.getElementById('dispatch-doc').value);
  if (!docId) {
    document.getElementById('dispatch-doc-info').style.display = 'none';
    document.getElementById('dispatch-prods-wrap').innerHTML = '<div style="text-align:center;padding:30px;color:var(--gray-400);font-size:13px;">Sélectionnez d\'abord un dentiste</div>';
    updateDispatchSummary();
    return;
  }
  const d = doctors.find(x => x.id === docId);
  document.getElementById('ddi-name').textContent  = `Dr. ${d.fn} ${d.ln} · ${d.clinic}`;
  document.getElementById('ddi-offer').textContent = d.offer.length
    ? `${d.offer.length} produit(s) inclus dans l'offre (0 TND)`
    : 'Aucune offre spéciale — tarification normale';
  document.getElementById('dispatch-doc-info').style.display = 'block';

  document.getElementById('dispatch-prods-wrap').innerHTML = products.map(p => {
    const offerItem = d.offer.find(o => o.prodId === p.id);
    const remaining = offerItem ? (offerItem.remaining ?? offerItem.qty) : 0;
    const inStock   = stockQty[p.id] || 0;
    const isFree    = offerItem && remaining > 0;
    return `<div class="dispatch-prod-row">
      <div class="prod-thumb"><img src="${p.img}" onerror="this.parentNode.innerHTML='🦷'" style="width:100%;height:100%;object-fit:contain;"></div>
      <div style="flex:1;">
        <div style="font-size:13px;font-weight:600;">${p.name}</div>
        <div style="font-size:11px;color:var(--gray-400);margin-top:2px;">
          Stock: ${inStock} · ${isFree ? `<span style="color:var(--green);font-weight:700;">Offre: ${remaining} restant(s)</span>` : 'Hors offre'}
        </div>
      </div>
      <span class="price-tag ${isFree ? 'price-free' : 'price-paid'}">${isFree ? '0 TND' : p.price + ' TND'}</span>
      <input class="dispatch-qty-input" type="number" min="0" max="${inStock}" value="0"
        id="dqty-${p.id}" oninput="updateDispatchSummary()" placeholder="0"
        ${inStock <= 0 ? 'disabled title="Rupture de stock"' : ''}>
    </div>`;
  }).join('');
  updateDispatchSummary();
}

function updateDispatchSummary() {
  const docId = parseInt(document.getElementById('dispatch-doc').value);
  const d     = docId ? doctors.find(x => x.id === docId) : null;
  const items = [];
  let ht = 0;
  products.forEach(p => {
    const el  = document.getElementById(`dqty-${p.id}`);
    if (!el) return;
    const qty = parseInt(el.value) || 0;
    if (!qty) return;
    const offerItem  = d?.offer?.find(o => o.prodId === p.id);
    const remaining  = offerItem ? (offerItem.remaining ?? offerItem.qty) : 0;
    const freeQty    = Math.min(qty, remaining);
    const paidQty    = qty - freeQty;
    const linePrice  = paidQty * p.price;
    ht += linePrice;
    items.push({ id: p.id, name: p.name, qty, freeQty, paidQty, unitPrice: p.price, linePrice, img: p.img });
  });
  const tva = ht * 0.19;
  const ttc = ht + tva;
  const btn = document.getElementById('dispatch-confirm-btn');
  if (!items.length || !d) {
    document.getElementById('dispatch-summary').innerHTML = '<div style="text-align:center;color:var(--gray-400);font-size:13px;padding:20px 0;">Aucun produit sélectionné</div>';
    btn.disabled = true; return;
  }
  document.getElementById('dispatch-summary').innerHTML = `
    <div style="max-height:260px;overflow-y:auto;margin-bottom:14px;">
    ${items.map(it => `<div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--gray-100);font-size:12.5px;">
      <div>
        <div style="font-weight:600;">${it.name}</div>
        <div style="color:var(--gray-400);font-size:11px;">×${it.qty}${it.freeQty ? ` · <span style="color:var(--green)">${it.freeQty} offert(s)</span>` : ''}${it.paidQty ? ` · ${it.paidQty} facturé(s)` : ''}</div>
      </div>
      <div style="font-weight:700;color:${it.linePrice === 0 ? 'var(--green)' : 'var(--blue)'};">${it.linePrice === 0 ? '0.00' : it.linePrice.toFixed(2)} TND</div>
    </div>`).join('')}
    </div>
    <div style="border-top:2px solid var(--gray-200);padding-top:12px;">
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;"><span>Sous-total HT</span><span>${ht.toFixed(2)} TND</span></div>
      <div style="display:flex;justify-content:space-between;font-size:13px;padding:4px 0;color:var(--gray-400);"><span>TVA 19%</span><span>${tva.toFixed(2)} TND</span></div>
      <div style="display:flex;justify-content:space-between;font-size:15px;font-weight:800;padding:8px 0;color:var(--blue);border-top:1px solid var(--gray-200);margin-top:4px;"><span>TOTAL TTC</span><span>${ttc.toFixed(2)} TND</span></div>
    </div>`;
  btn.disabled = false;
}

async function confirmDispatch() {
  const docId = parseInt(document.getElementById('dispatch-doc').value);
  const d     = doctors.find(x => x.id === docId);
  const items = [];
  let ht = 0;
  products.forEach(p => {
    const el  = document.getElementById(`dqty-${p.id}`);
    if (!el) return;
    const qty = parseInt(el.value) || 0;
    if (!qty) return;
    const offerItem = d.offer.find(o => o.prodId === p.id);
    const remaining = offerItem ? (offerItem.remaining ?? offerItem.qty) : 0;
    const freeQty   = Math.min(qty, remaining);
    const paidQty   = qty - freeQty;
    const linePrice = paidQty * p.price;
    ht += linePrice;
    items.push({ id: p.id, name: p.name, qty, freeQty, paidQty, unitPrice: p.price, linePrice, img: p.img });
  });
  const tva = ht * 0.19;
  const ttc = ht + tva;
  try {
    const result = await api('confirm_dispatch', { docId, items, ht, tva, ttc });
    if (!result) return;
    const inv = result.invoice;
    // Mise à jour locale
    items.forEach(item => {
      stockQty[item.id] = (stockQty[item.id] || 0) - item.qty;
      if (item.freeQty > 0) {
        const oi = d.offer.find(o => o.prodId === item.id);
        if (oi) oi.remaining = (oi.remaining ?? oi.qty) - item.freeQty;
      }
    });
    invoices.unshift(inv);
    historyData.unshift({
      docId, docName: inv.docName,
      items: items.map(i => ({ name: i.name, qty: i.qty })),
      total: ttc, time: `${inv.date} ${inv.time}`, invId: inv.id
    });
    showInvoice(inv);
    renderDispatch();
    renderDashboard();
    showToast(`🧾 Facture ${inv.id} générée!`, 'success');
  } catch(e) {
    showToast('❌ Erreur lors de la confirmation', 'error');
  }
}

// ── History ──────────────────────────────
function renderHistory() {
  document.getElementById('history-list').innerHTML = historyData.length
    ? historyData.map(h => `<div class="hist-item">
        <div class="hist-dot out">📤</div>
        <div class="hist-main">
          <div class="hist-title">${h.docName} · ${h.invId}</div>
          <div class="hist-sub">${h.items.map(i => i.name + '×' + i.qty).join(' · ')}</div>
        </div>
        <div style="text-align:right;">
          <div class="hist-time">${h.time}</div>
          <div style="font-size:13px;font-weight:800;color:var(--blue);margin-top:3px;">${(+h.total).toFixed(2)} TND</div>
        </div>
      </div>`).join('')
    : '<div style="text-align:center;padding:50px;color:var(--gray-400);">Aucun mouvement enregistré</div>';
}

// ── Invoices ──────────────────────────────
function renderInvoices() {
  document.getElementById('inv-table').innerHTML = invoices.length
    ? invoices.map(inv => {
        const payStatus = inv.pay_status || 'attente';
        const payLabel  = payStatus === 'payee' ? 'Payée' : payStatus === 'retard' ? 'En retard' : 'En attente';
        const payCls    = payStatus === 'payee' ? 'pay-payee' : payStatus === 'retard' ? 'pay-retard' : 'pay-attente';
        return `<tr>
          <td style="font-weight:700;color:var(--blue);">${inv.id}</td>
          <td>${inv.docName}</td>
          <td>${inv.date}</td>
          <td>${inv.items.length} produit(s)</td>
          <td>${(+inv.ht).toFixed(2)} TND</td>
          <td>${(+inv.tva).toFixed(2)} TND</td>
          <td style="font-weight:800;">${(+inv.ttc).toFixed(2)} TND</td>
          <td>
            <span class="${payCls}">${payLabel}</span>
            ${payStatus !== 'payee' ? `<button class="btn btn-ghost btn-xs" style="margin-left:6px;" onclick="openPaiementModal('${inv.id}', ${inv.ttc})">Encaisser</button>` : ''}
          </td>
          <td><button class="btn btn-ghost btn-xs" onclick='showInvoice(${JSON.stringify(inv).replace(/'/g, "&#39;")})'>🧾 Voir</button></td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="9" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune facture</td></tr>';
}

function openPaiementModal(invId, ttc) {
  currentPayInvId = invId;
  document.getElementById('pay-inv-id').value  = invId;
  document.getElementById('pay-montant').value = parseFloat(ttc).toFixed(2);
  document.getElementById('pay-date').value    = new Date().toISOString().slice(0, 10);
  document.getElementById('pay-mode').value    = 'especes';
  document.getElementById('pay-notes').value   = '';
  openM('modal-paiement');
}

async function savePaiement() {
  const invId   = document.getElementById('pay-inv-id').value;
  const montant = parseFloat(document.getElementById('pay-montant').value) || 0;
  const date    = document.getElementById('pay-date').value;
  const mode    = document.getElementById('pay-mode').value;
  const notes   = document.getElementById('pay-notes').value.trim();
  if (!invId || montant <= 0 || !date) { showToast('⚠️ Remplir tous les champs requis', 'error'); return; }
  try {
    const result = await api('add_paiement', { invId, montant, date, mode, notes });
    if (!result) return;
    // Update local invoice pay_status
    const inv = invoices.find(i => i.id === invId);
    if (inv) inv.pay_status = result.pay_status || 'payee';
    closeM('modal-paiement');
    renderInvoices();
    showToast(`💳 Paiement enregistré pour ${invId}`, 'success');
  } catch(e) {
    showToast('❌ Erreur enregistrement paiement', 'error');
  }
}

function showInvoice(inv) {
  const d = inv.doc;
  document.getElementById('invoice-print').innerHTML = `
    <div class="inv-head">
      <div class="inv-logo-block">
        <div class="inv-logo">DDS<span> Company</span></div>
        <div class="inv-logo-sub">Fournisseur d'Implants Dentaires DIO — Tunisie</div>
        <div style="margin-top:12px;font-size:12px;color:#475569;line-height:1.7;">
          Residence Simpar Lilia, Jardin D'el Menzah 2<br>
          Ariana 2094, Tunisie<br>
          Tél: 55 664 142 / 54 669 053<br>
          Email: dds@dds.tn
        </div>
      </div>
      <div class="inv-meta">
        <div class="inv-num">${inv.id}</div>
        <div class="inv-date">Date: ${inv.date}</div>
        <div class="inv-date">Heure: ${inv.time}</div>
        <div style="margin-top:16px;"><span class="inv-stamp">FACTURE ORIGINALE</span></div>
      </div>
    </div>
    <div class="inv-parties">
      <div>
        <div class="inv-party-label">Vendeur (Fournisseur)</div>
        <div class="inv-party-name">DDS Company</div>
        <div class="inv-party-detail">Residence Simpar Lilia, Jardin D'el Menzah 2<br>Ariana 2094, Tunisie<br>Tél: 55 664 142</div>
      </div>
      <div>
        <div class="inv-party-label">Client (Dentiste)</div>
        <div class="inv-party-name">Dr. ${d.fn} ${d.ln}</div>
        <div class="inv-party-detail">${d.clinic}<br>${d.addr || ''}<br>${d.city}<br>Tél: ${d.tel}</div>
      </div>
    </div>
    <table class="inv-table">
      <thead><tr><th>#</th><th>Produit</th><th>Qté</th><th>Prix Unit. (TND)</th><th>Remise Offre</th><th>Montant (TND)</th></tr></thead>
      <tbody>
        ${inv.items.map((item, i) => `<tr>
          <td style="color:#94A3B8;">${i + 1}</td>
          <td><div style="font-weight:600;font-size:13px;">${item.name}</div>
            ${item.freeQty ? `<div style="font-size:11px;color:#059669;margin-top:2px;">${item.freeQty} unité(s) incluse(s) dans l'offre</div>` : ''}
          </td>
          <td style="font-weight:700;">${item.qty}</td>
          <td>${item.paidQty > 0 ? (+item.unitPrice).toFixed(2) : '—'}</td>
          <td>${item.freeQty ? `<span class="inv-free-tag">${item.freeQty}×0 TND</span>` : '—'}</td>
          <td style="font-weight:700;color:${item.linePrice == 0 ? '#059669' : '#0B1F3A'};">${(+item.linePrice).toFixed(2)}</td>
        </tr>`).join('')}
      </tbody>
    </table>
    <div style="display:flex;justify-content:flex-end;">
      <div class="inv-totals">
        <div class="inv-total-row"><span>Sous-total HT</span><span>${(+inv.ht).toFixed(2)} TND</span></div>
        <div class="inv-total-row"><span>TVA (19%)</span><span>${(+inv.tva).toFixed(2)} TND</span></div>
        <div class="inv-total-row total"><span>TOTAL TTC</span><span>${(+inv.ttc).toFixed(2)} TND</span></div>
      </div>
    </div>
    <div class="inv-footer">
      DDS Company · Fournisseur Officiel DIO Implants Tunisie<br>
      Merci pour votre confiance — dds@dds.tn · www.dds.tn<br>
      <div style="margin-top:12px;font-size:10px;color:#CBD5E1;">Facture générée le ${inv.date} à ${inv.time} · Réf: ${inv.id}</div>
    </div>`;
  openM('modal-invoice');
}

// ── Stock Modal ──────────────────────────
function quickAddStock(prodId) {
  document.getElementById('ms-prod').value = prodId;
  openStockModal();
}

function openStockModal() {
  const sel = document.getElementById('ms-prod');
  sel.innerHTML = products.map(p => `<option value="${p.id}">${p.name}</option>`).join('');
  openM('modal-stock');
}

async function saveStockEntry() {
  const pid  = parseInt(document.getElementById('ms-prod').value);
  const qty  = parseInt(document.getElementById('ms-qty').value) || 0;
  const note = document.getElementById('ms-note').value;
  if (!qty || qty < 1) { showToast('⚠️ Quantité invalide', 'error'); return; }
  const p = products.find(x => x.id === pid);
  try {
    const result = await api('add_stock', { prodId: pid, qty, note: note || 'Entrée stock' });
    if (!result) return;
    stockQty[pid] = result.newQty;
    closeM('modal-stock');
    document.getElementById('ms-qty').value  = '';
    document.getElementById('ms-note').value = '';
    renderDashboard();
    renderStockPage();
    showToast(`📦 +${qty} ${p.name}`, 'success');
  } catch(e) {
    showToast('❌ Erreur sauvegarde stock', 'error');
  }
}

// ── Achats ────────────────────────────────
function renderAchats() {
  const tbody = document.getElementById('achats-table');
  if (!achats.length) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400);">Aucun achat enregistré</td></tr>';
    return;
  }
  tbody.innerHTML = achats.map(a => {
    const statutCls   = a.statut === 'recu' ? 'ach-recu' : a.statut === 'partiel' ? 'ach-partiel' : 'ach-attente';
    const statutLabel = a.statut === 'recu' ? 'Reçu' : a.statut === 'partiel' ? 'Partiel' : 'En attente';
    const items       = a.items || [];
    const total       = a.total || items.reduce((s, i) => s + ((+i.prix_unitaire || 0) * (+i.quantite || 0)), 0);
    return `<tr>
      <td style="white-space:nowrap;font-weight:600;">${a.date || '—'}</td>
      <td>${a.fournisseur || '—'}</td>
      <td style="font-weight:600;color:var(--blue);">${a.ref_bon || '—'}</td>
      <td style="font-size:12px;color:var(--gray-600);">${items.length} produit(s)</td>
      <td style="font-weight:700;">${parseFloat(total).toFixed(2)} TND</td>
      <td><span class="${statutCls}">${statutLabel}</span></td>
      <td>${a.transporteur || '—'}</td>
      <td>
        <button class="btn btn-ghost btn-xs" onclick="viewAchat(${a.id})">Voir</button>
      </td>
    </tr>`;
  }).join('');
}

function openAchatModal() {
  // Reset form
  document.getElementById('ac-fournisseur').value = '';
  document.getElementById('ac-ref').value         = '';
  document.getElementById('ac-date').value        = new Date().toISOString().slice(0, 10);
  document.getElementById('ac-statut').value      = 'recu';
  document.getElementById('ac-transporteur').value = '';
  document.getElementById('ac-notes').value        = '';
  document.getElementById('ac-items-body').innerHTML = '';
  updateAchatTotal();

  // Populate datalists
  const fList = document.getElementById('ac-fournisseur-list');
  fList.innerHTML = fournisseurs.map(f => `<option value="${f.nom || f}">`).join('');
  const tList = document.getElementById('ac-transporteur-list');
  tList.innerHTML = transporteurs.map(t => `<option value="${t.nom || t}">`).join('');

  // Add first item row
  addAchatItem();
  openM('modal-achat');
}

function addAchatItem() {
  const tbody = document.getElementById('ac-items-body');
  const idx   = tbody.children.length;
  const row   = document.createElement('tr');
  row.dataset.idx = idx;
  row.innerHTML = `
    <td>
      <select class="finput" style="font-size:12px;padding:5px 8px;" onchange="updateAchatTotal()" data-role="prod">
        <option value="">— Produit —</option>
        ${products.map(p => `<option value="${p.id}" data-price="${p.price}">${p.name}</option>`).join('')}
      </select>
    </td>
    <td><input class="finput" type="number" min="1" value="1" style="font-size:12px;padding:5px 8px;width:70px;" oninput="updateAchatTotal()" data-role="qty"></td>
    <td><input class="finput" type="number" min="0" step="0.01" value="0" style="font-size:12px;padding:5px 8px;width:100px;" oninput="updateAchatTotal()" data-role="prix"></td>
    <td style="font-weight:600;color:var(--blue);" data-role="total">0.00</td>
    <td><button class="achat-item-remove" onclick="removeAchatItem(this)" title="Supprimer">×</button></td>
  `;

  // When product is selected, auto-fill price
  row.querySelector('[data-role=prod]').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const price = opt.dataset.price || 0;
    row.querySelector('[data-role=prix]').value = parseFloat(price).toFixed(2);
    updateAchatTotal();
  });

  tbody.appendChild(row);
}

function removeAchatItem(btn) {
  btn.closest('tr').remove();
  updateAchatTotal();
}

function updateAchatTotal() {
  let total = 0;
  document.querySelectorAll('#ac-items-body tr').forEach(row => {
    const qty  = parseFloat(row.querySelector('[data-role=qty]')?.value) || 0;
    const prix = parseFloat(row.querySelector('[data-role=prix]')?.value) || 0;
    const line = qty * prix;
    const cell = row.querySelector('[data-role=total]');
    if (cell) cell.textContent = line.toFixed(2);
    total += line;
  });
  document.getElementById('ac-total-display').textContent = total.toFixed(2) + ' TND';
}

async function saveAchat() {
  const fournisseur  = document.getElementById('ac-fournisseur').value.trim();
  const ref_bon      = document.getElementById('ac-ref').value.trim();
  const date         = document.getElementById('ac-date').value;
  const statut       = document.getElementById('ac-statut').value;
  const transporteur = document.getElementById('ac-transporteur').value.trim();
  const notes        = document.getElementById('ac-notes').value.trim();

  if (!fournisseur || !date) { showToast('⚠️ Fournisseur et date requis', 'error'); return; }

  const items = [];
  let total = 0;
  document.querySelectorAll('#ac-items-body tr').forEach(row => {
    const prodId = row.querySelector('[data-role=prod]')?.value;
    const qty    = parseFloat(row.querySelector('[data-role=qty]')?.value) || 0;
    const prix   = parseFloat(row.querySelector('[data-role=prix]')?.value) || 0;
    if (prodId && qty > 0) {
      const prod = products.find(p => p.id === +prodId);
      items.push({ produit_id: +prodId, nom: prod?.name || '', quantite: qty, prix_unitaire: prix });
      total += qty * prix;
    }
  });

  if (!items.length) { showToast('⚠️ Ajouter au moins un produit', 'error'); return; }

  try {
    const result = await api('save_achat', { fournisseur, ref_bon, date, statut, transporteur, notes, items, total });
    if (!result) return;
    // If statut = recu, update local stock
    if (statut === 'recu') {
      items.forEach(item => {
        stockQty[item.produit_id] = (stockQty[item.produit_id] || 0) + item.quantite;
      });
      renderDashboard();
    }
    achats.unshift({ id: result.id, fournisseur, ref_bon, date, statut, transporteur, notes, items, total });
    closeM('modal-achat');
    renderAchats();
    showToast('📫 Achat enregistré!', 'success');
  } catch(e) {
    showToast('❌ Erreur enregistrement achat', 'error');
  }
}

function viewAchat(id) {
  const a = achats.find(x => x.id === id);
  if (!a) return;
  const items = a.items || [];
  const total = a.total || items.reduce((s, i) => s + ((+i.prix_unitaire || 0) * (+i.quantite || 0)), 0);
  const statutLabel = a.statut === 'recu' ? 'Reçu' : a.statut === 'partiel' ? 'Partiel' : 'En attente';
  alert(`Achat #${a.id}\nFournisseur: ${a.fournisseur}\nRéf: ${a.ref_bon || '—'}\nDate: ${a.date}\nStatut: ${statutLabel}\nTransporteur: ${a.transporteur || '—'}\n\nProduits:\n${items.map(i => `  • ${i.nom || i.produit_id} × ${i.quantite} @ ${parseFloat(i.prix_unitaire).toFixed(2)} TND`).join('\n')}\n\nTotal: ${parseFloat(total).toFixed(2)} TND`);
}

// ── Livraisons ────────────────────────────
function renderLivraisons() {
  const tbody = document.getElementById('livraisons-table');
  if (!livraisons.length) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Aucune livraison enregistrée</td></tr>';
    return;
  }
  tbody.innerHTML = livraisons.map(l => {
    const statut = l.statut || 'en_cours';
    const statutCls   = statut === 'livre'   ? 'liv-livre' : statut === 'retourne' ? 'liv-retour' : 'liv-encours';
    const statutLabel = statut === 'livre'   ? 'Livré'     : statut === 'retourne' ? 'Retourné'   : 'En cours';
    return `<tr>
      <td>${l.type || '—'}</td>
      <td style="font-weight:600;color:var(--blue);">${l.reference || '—'}</td>
      <td>${l.transporteur || '—'}</td>
      <td><span class="${statutCls}">${statutLabel}</span></td>
      <td style="white-space:nowrap;">${l.date || '—'}</td>
      <td>
        ${statut === 'en_cours'
          ? `<button class="btn btn-ghost btn-xs" onclick="openLivraisonStatutModal(${l.id}, '${(l.reference || '').replace(/'/g, "\\'")}', '${statut}')">Mettre à jour</button>`
          : `<span style="font-size:11px;color:var(--gray-400);">${statut === 'livre' ? 'Terminée' : 'Clôturée'}</span>`
        }
      </td>
    </tr>`;
  }).join('');
}

function openLivraisonStatutModal(id, ref, currentStatut) {
  currentLivraisonId = id;
  document.getElementById('lv-ref').value    = ref;
  document.getElementById('lv-statut').value = currentStatut === 'en_cours' ? 'livre' : currentStatut;
  document.getElementById('lv-notes').value  = '';
  openM('modal-livraison-statut');
}

async function saveLivraisonStatut() {
  const id     = currentLivraisonId;
  const statut = document.getElementById('lv-statut').value;
  const notes  = document.getElementById('lv-notes').value.trim();
  try {
    const result = await api('update_livraison_statut', { id, statut, notes });
    if (!result) return;
    const lv = livraisons.find(x => x.id === id);
    if (lv) lv.statut = statut;
    closeM('modal-livraison-statut');
    renderLivraisons();
    showToast('🚚 Statut livraison mis à jour', 'success');
  } catch(e) {
    showToast('❌ Erreur mise à jour livraison', 'error');
  }
}

// ── Export CSV ───────────────────────────
function exportCSV() {
  const rows = ['Produit,Catégorie,Prix TND,Stock,Statut',
    ...products.map(p => `"${p.name}",${p.cat},${p.price},${stockQty[p.id] || 0},${getStockStatus(stockQty[p.id] || 0).label}`)
  ].join('\n');
  const a = document.createElement('a');
  a.href = 'data:text/csv;charset=utf-8,\uFEFF' + encodeURIComponent(rows);
  a.download = 'dds_stock.csv'; a.click();
  showToast('📊 Export CSV prêt!');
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

// ── Init ─────────────────────────────────
async function init() {
  try {
    const [prods, hist, docs, invs] = await Promise.all([
      api('get_products'),
      api('get_history'),
      api('get_doctors'),
      api('get_invoices'),
    ]);
    if (!prods || !hist || !docs || !invs) return;
    products    = prods.map(p => ({ ...p, id: +p.id, price: +p.price }));
    stockQty    = {};
    products.forEach(p => { stockQty[p.id] = +(p.stock_qty ?? 0); });
    historyData = hist;
    doctors     = docs.map(d => ({ ...d, id: +d.id }));
    invoices    = invs;

    // Load supplementary data (non-blocking)
    Promise.all([
      api('get_transporteurs'),
      api('get_fournisseurs'),
      api('get_achats'),
      api('get_livraisons'),
    ]).then(([trans, fourn, ach, liv]) => {
      transporteurs = trans || [];
      fournisseurs  = fourn || [];
      achats        = ach   || [];
      livraisons    = liv   || [];
    }).catch(() => {
      // These endpoints may not exist yet — fail silently
    });

    renderDashboard();
  } catch(e) {
    console.error(e);
    showToast('❌ Erreur connexion base de données', 'error');
  }
}

init();
</script>
</body>
</html>
