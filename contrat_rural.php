<?php
require_once __DIR__ . '/../portail/api/lib/auth.php';
bootSession();
requireLoginPage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contrats Ruraux 2026–2033 — Courson-Monteloup</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js" integrity="sha384-FcQlsUOd0TJjROrBxhJdUhXTUgNJQxTMcxZe6nHbaEfFL1zjQ+bq/uRoBQxb0KMo" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" integrity="sha384-JcnsjUPPylna1s1fvi1u12X5qjY5OL56iySh75FdtrwhO/SWXgMjoVqcKyIIWOLk" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js" integrity="sha384-+mbV2IY1Zk/X1p/nWllGySJSUN8uMs+gUAN10Or95UBH0fpj6GfKgPmgC5EXieXG" crossorigin="anonymous"></script>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f5f7; color: #222; line-height: 1.5; font-size: 14px; }
    a { color: inherit; text-decoration: none; }

    header { background: #1a3a5c; color: #fff; padding: 14px 32px; display: flex; align-items: center; gap: 14px; }
    .logo-circle { width: 42px; height: 42px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; transition: transform 0.15s; }
    .logo-circle img { width: 100%; height: 100%; object-fit: cover; }
    a.logo-link { display: flex; }
    a.logo-link:hover .logo-circle { transform: scale(1.08); }
    .header-title { flex: 1; }
    header h1 { font-size: 1.15rem; font-weight: 700; }
    header p { font-size: 0.78rem; opacity: 0.7; margin-top: 1px; }
    .header-actions { display: flex; gap: 8px; align-items: center; }

    .btn { padding: 6px 13px; border-radius: 6px; border: none; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: background 0.15s; }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary { background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3); }
    .btn-secondary:hover { background: rgba(255,255,255,0.25); }
    .btn-outline { background: #fff; color: #1a3a5c; border: 1px solid #c5cdd6; }
    .btn-outline:hover { background: #f0f4f8; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-danger:hover { background: #b91c1c; }
    .btn-green { background: #2e7d32; color: #fff; }
    .btn-green:hover { background: #1b5e20; }
    .btn-sm { padding: 3px 8px; font-size: 0.72rem; }

    main { max-width: 1200px; margin: 0 auto; padding: 20px 20px 60px; }

    .kpi-bar { margin-bottom: 18px; position: sticky; top: 0; z-index: 10; background: #f4f5f7; padding: 10px 0 6px; display: flex; flex-direction: column; gap: 10px; }
    .kpi-card { background: #fff; border-radius: 8px; padding: 11px 15px; box-shadow: 0 1px 4px rgba(0,0,0,.08); border-top: 3px solid #1a3a5c; }
    .kpi-card.green { border-top-color: #2e7d32; }
    .kpi-card.orange { border-top-color: #e65100; }
    .kpi-card.blue { border-top-color: #1565c0; }
    .kpi-card.red { border-top-color: #dc2626; }
    .kpi-label { font-size: 0.68rem; color: #666; text-transform: uppercase; letter-spacing: .5px; }
    .kpi-value { font-size: 1.3rem; font-weight: 700; margin: 3px 0 1px; color: #1a3a5c; }
    .kpi-card.green .kpi-value { color: #2e7d32; }
    .kpi-card.orange .kpi-value { color: #e65100; }
    .kpi-card.red .kpi-value { color: #dc2626; }
    .kpi-sub { font-size: 0.68rem; color: #888; }

    /* KPI contrats */
    .kpi-contrats-row { display: grid; gap: 12px; }
    .kpi-contrats-row.n1 { grid-template-columns: 1fr; }
    .kpi-contrats-row.n2 { grid-template-columns: 1fr 1fr; }
    .kpi-contrat { background: #fff; border-radius: 8px; padding: 14px 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
    .kpi-contrat-header { display: flex; justify-content: space-between; margin-bottom: 8px; }
    .kpi-contrat-nom { font-weight: 700; font-size: 0.95rem; }
    .kpi-contrat-periode { font-size: 0.78rem; color: #666; }
    .kpi-contrat-jauge { position: relative; height: 18px; background: #f1f5f9; border-radius: 9px; overflow: hidden; margin-bottom: 8px; }
    .jauge-fill { height: 100%; transition: width 0.3s; }
    .jauge-label { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); font-size: 0.72rem; font-weight: 700; color: #1f2937; }
    .kpi-contrat-stats { font-size: 0.82rem; color: #444; line-height: 1.6; }
    .kpi-compact-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }

    .tabs-nav { display: flex; gap: 2px; border-bottom: 2px solid #e0e4e8; margin-bottom: 20px; }
    .tab-btn { padding: 7px 16px; border: none; background: none; font-size: 0.85rem; font-weight: 600; color: #666; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.15s; }
    .tab-btn:hover { color: #1a3a5c; }
    .tab-btn.active { color: #1a3a5c; border-bottom-color: #1a3a5c; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }

    .card { background: #fff; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.08); padding: 18px 22px; margin-bottom: 18px; }
    .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .card-title { font-size: 0.9rem; font-weight: 700; color: #1a3a5c; }

    .table-wrap { overflow-x: auto; }
    table { border-collapse: collapse; width: 100%; font-size: 0.8rem; }
    thead th { background: #f0f4f8; color: #444; font-weight: 600; text-align: left; padding: 7px 9px; white-space: nowrap; border-bottom: 2px solid #dde1e7; font-size: 0.72rem; text-transform: uppercase; letter-spacing: .3px; }
    thead th.amount, td.amount { text-align: right; }
    tbody tr { border-bottom: 1px solid #f0f0f0; }
    tbody tr:hover { background: #fafbfd; }
    tbody tr.section-row:hover { background: #1a3a5c; }
    tbody td { padding: 6px 9px; }
    .total-row { background: #e8edf4; font-weight: 700; border-top: 2px solid #1a3a5c; }
    .section-row { background: #1a3a5c; color: #fff; font-weight: 700; }
    .section-row td { padding: 5px 9px; }
    .subsection-row { background: #f0f4f8; font-weight: 600; color: #1a3a5c; }
    .subsection-row td { padding: 5px 9px; }
    .detail-sub-row td { color: #555; padding-left: 22px !important; background: #fafbfd; }
    .solde-pos { color: #2e7d32; font-weight: 700; }
    .solde-neg { color: #dc2626; font-weight: 700; }

    /* Badges contrat */
    .contrat-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.72rem; font-weight: 700; }
    .contrat-badge.none { background: #f3f4f6; color: #9ca3af; }
    .sortable-th { cursor: pointer; user-select: none; white-space: nowrap; }
    .sortable-th:hover { background: #e8edf4; }
    .sort-icon { margin-left: 3px; opacity: 0.3; font-size: 0.68rem; }
    .sortable-th.sorted .sort-icon { opacity: 1; }
    .statut-badge { display: inline-block; padding: 2px 7px; border-radius: 12px; font-size: 0.7rem; font-weight: 600; }
    .statut-valide { background: #dcfce7; color: #166534; }
    .statut-cours { background: #dbeafe; color: #1e40af; }
    .statut-avalidier { background: #fef9c3; color: #854d0e; }
    .statut-realise { background: #e0f2fe; color: #0369a1; }

    .filters-bar { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; flex-wrap: wrap; }
    .filters-bar select { padding: 4px 9px; border: 1px solid #dde1e7; border-radius: 6px; font-size: 0.8rem; background: #fff; }
    .action-btns { display: flex; gap: 3px; white-space: nowrap; }

    .pf-table input[type="number"] { width: 88px; border: 1px solid #dde1e7; border-radius: 4px; padding: 2px 4px; font-size: 0.76rem; text-align: right; background: #fffbea; font-family: inherit; }
    .pf-table input[type="number"]:focus { outline: none; border-color: #2563eb; }

    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 100; align-items: center; justify-content: center; }
    .modal-overlay.open { display: flex; }
    .modal-overlay.locked { background: rgba(15,30,50,0.85); backdrop-filter: blur(4px); z-index: 200; }

    .btn-user { background: rgba(255,255,255,0.18); color: #fff; border: 1px solid rgba(255,255,255,0.35); display: inline-flex; align-items: center; gap: 6px; }
    .btn-user:hover { background: rgba(255,255,255,0.28); }
    .btn-user.empty { background: #fbbf24; color: #1a3a5c; border-color: #f59e0b; animation: pulse 1.8s ease-in-out infinite; }
    @keyframes pulse { 0%,100%{box-shadow:0 0 0 0 rgba(251,191,36,0.5);} 50%{box-shadow:0 0 0 6px rgba(251,191,36,0);} }
    .user-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 6px; background: #fff; transition: background .12s; }
    .user-row:hover { background: #f0f7ff; border-color: #93c5fd; cursor: pointer; }
    .user-row .name { font-weight: 600; color: #1a3a5c; }
    .user-row .meta { font-size: .75rem; color: #6b7280; }
    .app-locked main, .app-locked .tabs-nav, .app-locked .kpi-bar { visibility: hidden; }
    .sync-banner { position: sticky; top: 0; z-index: 20; background: #fff3cd; border-bottom: 2px solid #e0a800; color: #5c4400; padding: 10px 32px; font-size: .88rem; }
    .sync-banner.grave { background: #fdecea; border-color: #dc2626; color: #7f1d1d; }
    .sync-banner a { text-decoration: underline; }
    .sync-banner button { margin-left: 8px; padding: 3px 10px; border-radius: 5px; border: 1px solid currentColor; background: #fff; color: inherit; cursor: pointer; font-size: .82rem; }
    .sync-banner[hidden] { display: none; }
    .modal { background: #fff; border-radius: 12px; padding: 26px 30px; max-width: 620px; width: 92%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
    .modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
    .modal-title { font-size: 0.95rem; font-weight: 700; color: #1a3a5c; }
    .modal-close { background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #666; padding: 2px 6px; }
    .modal-close:hover { color: #222; }

    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
    .form-row.full { grid-template-columns: 1fr; }
    .form-group { display: flex; flex-direction: column; gap: 3px; }
    .form-group label { font-size: 0.75rem; font-weight: 600; color: #444; }
    .form-group input, .form-group select, .form-group textarea { padding: 6px 9px; border: 1px solid #dde1e7; border-radius: 6px; font-size: 0.8rem; background: #fff; font-family: inherit; }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,0.1); }
    .form-group textarea { resize: vertical; min-height: 56px; }
    .repartition-grid { display: grid; grid-template-columns: repeat(8, 1fr); gap: 5px; }
    .repartition-grid .year-label { font-size: 0.7rem; color: #666; font-weight: 600; text-align: center; }
    .repartition-grid input { text-align: right; padding: 4px 5px; font-size: 0.76rem; }

    .subv-preview { background: #f0f8f0; border: 1px solid #c3e6c3; border-radius: 6px; padding: 9px 12px; font-size: 0.8rem; color: #166534; margin-bottom: 10px; }
    .form-divider { height: 1px; background: #e8ecf0; margin: 14px 0; }
    .form-section-title { font-size: 0.8rem; font-weight: 700; color: #1a3a5c; margin-bottom: 8px; }
    .modal-footer { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }
    .checkbox-row { display: flex; align-items: center; gap: 8px; font-size: 0.8rem; cursor: pointer; }
    .checkbox-row input[type="checkbox"] { width: 14px; height: 14px; cursor: pointer; }

    /* Radios contrat (modal item) */
    .contrat-radio-group { display: flex; flex-direction: column; gap: 6px; margin-top: 4px; }
    .contrat-radio { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 1px solid #dde1e7; border-radius: 6px; cursor: pointer; font-size: 0.82rem; }
    .contrat-radio:hover { background: #f8fafc; }
    .contrat-radio input[type="radio"] { margin: 0; cursor: pointer; }

    .emprunt-row { background: #fff; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.08); padding: 12px 16px; margin-bottom: 8px; display: flex; align-items: center; gap: 14px; }
    .emprunt-info { flex: 1; }
    .emprunt-name { font-weight: 700; color: #1a3a5c; font-size: 0.88rem; }
    .emprunt-details { font-size: 0.76rem; color: #666; margin-top: 2px; }

    .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .chart-card { background: #fff; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.08); padding: 18px; }
    .chart-card.full { grid-column: 1 / -1; }
    .chart-card h3 { font-size: 0.85rem; font-weight: 700; color: #1a3a5c; margin-bottom: 10px; }
    canvas { max-height: 260px; }

    .compo-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px;
                     margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #eef1f5;
                     font-size: 0.78rem; color: #444; }
    .compo-filters select { padding: 3px 7px; border: 1px solid #dde1e7; border-radius: 6px;
                            font-size: 0.78rem; background: #fff; }
    .compo-sources { flex-basis: 100%; display: flex; flex-wrap: wrap; align-items: center; gap: 4px 14px; }
    .compo-group-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
                         letter-spacing: .03em; color: #8a94a0; }
    .compo-sep { border-left: 1px solid #e2e6eb; padding-left: 14px; }
    .compo-note { margin-top: 10px; font-size: 0.74rem; color: #666; line-height: 1.45; }
    .compo-note .warn { color: #b45309; font-weight: 600; }

    .alert { padding: 10px 14px; border-radius: 6px; font-size: 0.8rem; margin-bottom: 10px; }
    .alert-info { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }

    footer { background: #1a3a5c; color: rgba(255,255,255,0.65); text-align: center; padding: 14px; font-size: 0.78rem; margin-top: 32px; }
    #file-import { display: none; }

    /* Onglet Contrats */
    .timeline-card { background: #fff; border-radius: 8px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
    .timeline-grid { position: relative; }
    .timeline-row { position: relative; height: 32px; margin: 6px 0; background: #f8fafc; border-radius: 4px; }
    .timeline-bar { position: absolute; top: 4px; bottom: 4px; border-radius: 4px; padding: 0 10px; color: #fff; font-weight: 600; font-size: 0.78rem; display: flex; align-items: center; cursor: pointer; white-space: nowrap; overflow: hidden; }
    .timeline-marker { position: absolute; top: 0; bottom: 0; border-left: 2px dashed #dc2626; pointer-events: none; }
    .contrat-card { background: #fff; border-radius: 8px; padding: 16px; margin-bottom: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
    .contrat-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .contrat-card-header h3 { font-size: 1rem; }

    /* Plan : couverture CoR + années élections */
    .couverture-cor { display: flex; gap: 4px; margin-bottom: 12px; font-size: 0.7rem; }
    .couv-annee { flex: 1; text-align: center; padding: 4px; background: #f8fafc; border-radius: 4px; }
    .couv-annee .year-label { font-weight: 600; color: #555; }
    .couv-annee .dots { display: flex; gap: 2px; justify-content: center; margin-top: 3px; }
    .couv-annee .dots span { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
    .year-elec-2032 { background: #fef9c3 !important; }
    .year-elec-2033 { background: #dbeafe !important; }

    @media (max-width: 768px) {
      .kpi-compact-row { grid-template-columns: 1fr 1fr; }
      .kpi-contrats-row.n2 { grid-template-columns: 1fr; }
      .charts-grid { grid-template-columns: 1fr; }
      header { padding: 10px 14px; }
    }

    /* ===== ZONE COMMUNE ===== */
    .completude-bar { height: 8px; background: #f0f4f8; border-radius: 4px; margin-bottom: 18px; overflow: hidden; }
    .completude-fill { height: 100%; transition: width .3s ease; }
    .completude-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; }
    .completude-ok { background: #dcfce7; color: #166534; }
    .completude-partiel { background: #fef9c3; color: #854d0e; }
    .completude-ko { background: #fee2e2; color: #991b1b; }
    .required-star { color: #dc2626; margin-left: 2px; }
    .commune-section { margin-bottom: 22px; }
    .commune-section:last-child { margin-bottom: 0; }

    /* ===== ZONE ITEM ENRICHI ===== */
    .modal-large { max-width: 780px !important; }
    .item-section { border: 1px solid #e8ecf0; border-radius: 8px; margin-bottom: 8px; overflow: hidden; }
    .item-section > summary { display: flex; align-items: center; gap: 8px; padding: 9px 14px; cursor: pointer; background: #f8fafc; font-size: 0.82rem; font-weight: 700; color: #1a3a5c; user-select: none; list-style: none; }
    .item-section > summary::-webkit-details-marker { display: none; }
    .item-section > summary::before { content: "▸"; font-size: 0.75rem; transition: transform .2s; margin-right: 2px; }
    .item-section[open] > summary::before { transform: rotate(90deg); }
    .item-section > summary:hover { background: #f0f4f8; }
    .item-section-body { padding: 14px; }
    .completude-item-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.7rem; font-weight: 700; margin-left: 8px; }
    .ci-complet { background: #dcfce7; color: #166534; }
    .ci-partiel { background: #fef9c3; color: #854d0e; }
    .ci-insuffisant { background: #fee2e2; color: #991b1b; }
    tr.item-inactif td { opacity: 0.45; font-style: italic; }
    tr.item-inactif td .badge-inactif { display: inline-block; padding: 2px 7px; border-radius: 10px; background: #e5e7eb; color: #4b5563; font-size: 0.68rem; font-weight: 700; margin-left: 4px; font-style: normal; }
    .checkbox-filter { display: inline-flex; align-items: center; gap: 4px; font-size: 0.82rem; color: #444; cursor: pointer; }
    .checkbox-filter input { cursor: pointer; }
    .btn-toggle-actif { font-size: 0.85rem; padding: 3px 7px; }
    .echeancier-table { width: 100%; border-collapse: collapse; font-size: 0.78rem; margin-bottom: 6px; }
    .echeancier-table th { background: #f0f4f8; padding: 5px 8px; text-align: left; font-size: 0.7rem; color: #555; border-bottom: 1px solid #dde1e7; }
    .echeancier-table td { padding: 4px 5px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
    .echeancier-table select, .echeancier-table input { padding: 3px 6px; border: 1px solid #dde1e7; border-radius: 4px; font-size: 0.76rem; background: #fff; font-family: inherit; width: 100%; }
    .echeancier-table input[type="number"] { text-align: right; }
    .echeancier-warn { font-size: 0.75rem; color: #e65100; margin-top: 4px; }

    /* ===== ZONE DOSSIER CoR ===== */
    .checklist-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    .checklist-table th { background: #f0f4f8; padding: 8px 12px; text-align: left; font-size: 0.72rem; text-transform: uppercase; letter-spacing: .3px; color: #555; border-bottom: 2px solid #dde1e7; }
    .checklist-table td { padding: 10px 12px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
    .checklist-table tr:hover td { background: #fafbfd; }
    .checklist-link { color: #2563eb; cursor: pointer; text-decoration: underline; font-size: 0.75rem; }
    .statut-ok { color: #2e7d32; font-size: 1.1rem; }
    .statut-warn { color: #e65100; font-size: 1.1rem; }
    .statut-ko { color: #dc2626; font-size: 1.1rem; }
    .manquants-list { font-size: 0.72rem; color: #888; margin-top: 3px; }
    .engagement-row { display: flex; align-items: flex-start; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
    .engagement-row:last-child { border-bottom: none; }
    .engagement-row label { font-size: 0.82rem; line-height: 1.5; cursor: pointer; flex: 1; }
    .engagement-row input[type="checkbox"] { margin-top: 2px; flex-shrink: 0; width: 15px; height: 15px; cursor: pointer; }
    .engagement-date { padding: 3px 7px; border: 1px solid #dde1e7; border-radius: 4px; font-size: 0.76rem; }
    .generation-btns { display: flex; gap: 12px; flex-wrap: wrap; padding: 6px 0; }
    .fichiers-list { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; min-height: 36px; align-items: flex-start; }
    .fichier-item { position: relative; display: flex; flex-direction: column; align-items: center; gap: 4px; background: #f8fafc; border: 1px solid #dde1e7; border-radius: 8px; padding: 6px; width: 88px; }
    .fichier-thumb { width: 76px; height: 58px; object-fit: cover; border-radius: 4px; display: block; }
    .fichier-icon { font-size: 2rem; line-height: 1.2; display: block; text-align: center; }
    .fichier-name { font-size: .67rem; color: #555; text-align: center; word-break: break-all; width: 76px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .fichier-del { position: absolute; top: 3px; right: 3px; background: #dc2626; color: #fff; border: none; border-radius: 50%; width: 17px; height: 17px; font-size: .6rem; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0; line-height: 1; }
    .fichier-del:hover { background: #b91c1c; }
    .fichier-list-empty { color: #aaa; font-size: .82rem; font-style: italic; padding: 4px 0; }
    .upload-label { cursor: pointer; }
    .dossier-score { font-size: 1.5rem; font-weight: 700; }
    .dossier-score-ok { color: #2e7d32; }
    .dossier-score-warn { color: #e65100; }
    .dossier-score-ko { color: #dc2626; }
  </style>
</head>
<body>

<header>
  <a class="logo-link" href="/apps/index.html" title="Retour à l'accueil du portail">
    <div class="logo-circle">
      <img src="logo_courson_transpa_small400x400.png" alt="Courson" />
    </div>
  </a>
  <div class="header-title">
    <h1>Contrats Ruraux 2026–2033</h1>
    <p>Courson-Monteloup · Outil de planification budgétaire</p>
  </div>
  <div class="header-actions">
    <button class="btn btn-user" id="user-switch-btn" onclick="openUserPicker(false)" title="Changer de version">
      <span style="opacity:.85">📁</span> <span id="user-current-label">—</span> <span style="opacity:.6;font-size:.7rem">▾</span>
    </button>
    <button class="btn btn-secondary" onclick="manualSave()" id="save-btn">💾 Sauvegarder</button>
    <button class="btn btn-secondary" onclick="openParamsModal()">⚙ Paramètres</button>
    <label class="btn btn-secondary" style="cursor:pointer">
      📂 Charger
      <input type="file" id="file-import" accept=".json" onchange="importJSON(event)" />
    </label>
    <button class="btn btn-primary" onclick="exportJSON()">💾 Exporter</button>
    <a href="documentation-elus.html" target="_blank" class="btn btn-secondary" title="Ouvrir le guide d'utilisation">❓ Aide</a>
  </div>
</header>
<div id="sync-banner" class="sync-banner" role="alert" hidden></div>

<main>
  <div class="kpi-bar" id="kpi-bar"></div>

  <div class="tabs-nav">
    <button class="tab-btn" onclick="switchTab('commune',this)">🏛️ Commune</button>
    <button class="tab-btn active" onclick="switchTab('items',this)">📋 Items</button>
    <button class="tab-btn" onclick="switchTab('contrats',this)">📄 Contrats</button>
    <button class="tab-btn" onclick="switchTab('plan',this)">📊 Plan de financement</button>
    <button class="tab-btn" onclick="switchTab('emprunts',this)">💳 Emprunts</button>
    <button class="tab-btn" onclick="switchTab('charts',this)">📈 Graphiques</button>
    <button class="tab-btn" onclick="switchTab('dossier',this)">📁 Dossier CoR</button>
    <button class="tab-btn" onclick="switchTab('elus',this)">📁 Versions</button>
  </div>

  <!-- Tab: Commune -->
  <div id="tab-commune" class="tab-panel">
    <div class="card">
      <div class="card-header">
        <span class="card-title">🏛️ Identité et présentation de la commune</span>
        <div id="commune-completude-badge" class="completude-badge completude-ko">0% rempli</div>
      </div>
      <div class="completude-bar"><div id="commune-completude-fill" class="completude-fill" style="width:0%;background:#dc2626"></div></div>

      <div class="commune-section">
        <p class="form-section-title">Identité administrative</p>
        <div class="form-row">
          <div class="form-group"><label>Nom de la commune<span class="required-star">*</span></label><input type="text" id="com-nom" onchange="saveCommuneField('nom',this.value)" /></div>
          <div class="form-group"><label>Code postal<span class="required-star">*</span></label><input type="text" id="com-cp" onchange="saveCommuneField('code_postal',this.value)" /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Code INSEE</label><input type="text" id="com-insee" onchange="saveCommuneField('code_insee',this.value)" /></div>
          <div class="form-group"><label>EPCI<span class="required-star">*</span></label><input type="text" id="com-epci" onchange="saveCommuneField('epci',this.value)" /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Département</label><input type="text" id="com-dept" onchange="saveCommuneField('departement',this.value)" /></div>
          <div class="form-group"><label>Région</label><input type="text" id="com-region" onchange="saveCommuneField('region',this.value)" /></div>
        </div>
      </div>

      <div class="form-divider"></div>
      <div class="commune-section">
        <p class="form-section-title">Données socio-démographiques</p>
        <div class="form-row">
          <div class="form-group"><label>Population (habitants)<span class="required-star">*</span></label><input type="number" id="com-pop" min="0" onchange="saveCommuneField('population',parseInt(this.value)||0)" /></div>
          <div class="form-group"><label>Superficie (km²)</label><input type="number" id="com-superficie" min="0" step="0.1" onchange="saveCommuneField('superficie_km2',parseFloat(this.value)||0)" /></div>
        </div>
      </div>

      <div class="form-divider"></div>
      <div class="commune-section">
        <p class="form-section-title">Contact mairie</p>
        <div class="form-row">
          <div class="form-group"><label>Prénom du maire</label><input type="text" id="com-maire-prenom" onchange="saveCommuneNested('maire','prenom',this.value)" /></div>
          <div class="form-group"><label>Nom du maire<span class="required-star">*</span></label><input type="text" id="com-maire-nom" onchange="saveCommuneNested('maire','nom',this.value)" /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Courriel</label><input type="email" id="com-maire-email" onchange="saveCommuneNested('maire','courriel',this.value)" /></div>
          <div class="form-group"><label>Téléphone</label><input type="tel" id="com-maire-tel" onchange="saveCommuneNested('maire','telephone',this.value)" /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Voie (adresse mairie)</label><input type="text" id="com-addr-voie" onchange="saveCommuneNested('adresse_mairie','voie',this.value)" /></div>
          <div class="form-group"><label>Code postal mairie</label><input type="text" id="com-addr-cp" onchange="saveCommuneNested('adresse_mairie','cp',this.value)" /></div>
        </div>
      </div>

      <div class="form-divider"></div>
      <div class="commune-section">
        <p class="form-section-title">Présentation et contexte<span class="required-star">*</span></p>
        <div class="form-row full">
          <div class="form-group"><label>Présentation générale de la commune<span class="required-star">*</span></label>
            <textarea id="com-presentation" rows="5" placeholder="Décrire la commune, son histoire, ses atouts, sa situation géographique…" onchange="saveCommuneField('presentation_generale',this.value)"></textarea>
          </div>
        </div>
        <div class="form-row full">
          <div class="form-group"><label>Contexte territorial</label>
            <textarea id="com-contexte" rows="3" placeholder="Situation par rapport à l'intercommunalité, aux axes routiers, au bassin de vie…" onchange="saveCommuneField('contexte_territorial',this.value)"></textarea>
          </div>
        </div>
      </div>

      <div class="form-divider"></div>
      <div class="commune-section">
        <p class="form-section-title">Document d'urbanisme</p>
        <div class="form-row">
          <div class="form-group"><label>Type de document</label>
            <select id="com-urba-type" onchange="saveCommuneNested('documents_urbanisme','type',this.value)">
              <option value="">Non renseigné</option>
              <option value="PLU">PLU — Plan Local d'Urbanisme</option>
              <option value="PLUi">PLUi — PLU intercommunal</option>
              <option value="RNU">RNU — Règlement National d'Urbanisme</option>
              <option value="carte_communale">Carte communale</option>
            </select>
          </div>
          <div class="form-group"><label>Date d'approbation</label><input type="date" id="com-urba-date" onchange="saveCommuneNested('documents_urbanisme','date_approbation',this.value)" /></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="checkbox-row"><input type="checkbox" id="com-urba-revision" onchange="saveCommuneNested('documents_urbanisme','en_revision',this.checked)" /> En cours de révision</label>
          </div>
          <div></div>
        </div>
      </div>

    </div>
  </div>

  <!-- Tab: Items -->
  <div id="tab-items" class="tab-panel active">
    <div class="filters-bar">
      <button class="btn btn-green" onclick="openItemModal(null)">+ Ajouter un item</button>
      <button class="btn btn-outline" onclick="openCategoriesModal()">⚙ Catégories</button>
      <label>Catégorie <select id="filter-cat" onchange="renderItemsTab()"><option value="">Toutes</option></select></label>
      <label>Contrat <select id="filter-contrat" onchange="renderItemsTab()"><option value="">Tous</option></select></label>
      <label>Statut <select id="filter-statut" onchange="renderItemsTab()">
        <option value="">Tous</option>
        <option value="à valider">À valider</option>
        <option value="validé">Validé</option>
        <option value="en cours">En cours</option>
        <option value="réalisé">Réalisé</option>
      </select></label>
      <label class="checkbox-filter"><input type="checkbox" id="filter-hide-inactifs" onchange="renderItemsTab()" /> Masquer désactivés</label>
    </div>
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr id="items-thead-tr"></tr></thead>
          <tbody id="items-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tab: Contrats -->
  <div id="tab-contrats" class="tab-panel"></div>

  <!-- Tab: Plan -->
  <div id="tab-plan" class="tab-panel">
    <div class="card">
      <div class="card-header">
        <span class="card-title">Plan pluriannuel de trésorerie 2026–2033</span>
        <span style="font-size:0.74rem;color:#888">Cases jaunes = éditables directement</span>
      </div>
      <div class="table-wrap">
        <table class="pf-table" id="plan-table"></table>
      </div>
    </div>
  </div>

  <!-- Tab: Emprunts -->
  <div id="tab-emprunts" class="tab-panel">
    <div style="margin-bottom:14px">
      <button class="btn btn-green" onclick="openEmpruntModal(null)">+ Ajouter un emprunt</button>
    </div>
    <div id="emprunts-list"></div>
  </div>

  <!-- Tab: Dossier CoR -->
  <div id="tab-dossier" class="tab-panel">
    <div id="dossier-contrat-selector-wrap"></div>
    <div class="card">
      <div class="card-header">
        <span class="card-title" id="dossier-checklist-title">📋 Checklist du dossier de candidature</span>
        <div id="dossier-score-badge"></div>
      </div>
      <div class="table-wrap"><table class="checklist-table" id="dossier-checklist-table">
        <thead><tr><th style="width:40%">Pièce</th><th style="width:8%">Statut</th><th style="width:20%">Source</th><th>Éléments manquants</th></tr></thead>
        <tbody id="dossier-checklist-tbody"></tbody>
      </table></div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">📜 Engagements du bénéficiaire</span></div>
      <div id="dossier-engagements">
        <div class="engagement-row">
          <input type="checkbox" id="eng-duree" onchange="saveEngagement('duree_3ans',this.checked)" />
          <label for="eng-duree">Réalisation du programme dans un délai de <strong>5 ans</strong> à compter de la date d'approbation du contrat par la dernière assemblée délibérante</label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-fonct" onchange="saveEngagement('frais_fonctionnement',this.checked)" />
          <label for="eng-fonct">Prise en charge des <strong>frais de fonctionnement et d'entretien</strong> des équipements réalisés</label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-nc" onchange="saveEngagement('non_commencement',this.checked)" />
          <label for="eng-nc"><strong>Non-commencement des travaux</strong> avant l'approbation du programme par la Région et le Département</label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-dest" onchange="saveEngagement('maintien_destination',this.checked)" />
          <label for="eng-dest">Maintien de la <strong>destination des équipements pendant 10 ans</strong> après la date d'approbation</label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-mention" onchange="saveEngagement('mention_region',this.checked)" />
          <label for="eng-mention">Mention <strong>Région Île-de-France + Département de l'Essonne</strong> (avec logos) sur toutes les communications relatives aux opérations</label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-ccpl" onchange="saveEngagement('courrier_ccpl',this.checked)" />
          <label for="eng-ccpl">Courrier d'information transmis à la <strong>CCPL</strong> — Date :
            <input type="date" id="eng-ccpl-date" class="engagement-date" style="margin-left:8px" onchange="saveEngagement('date_courrier_ccpl',this.value)" />
          </label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-ddfip" onchange="saveEngagement('avis_ddfip',this.checked)" />
          <label for="eng-ddfip">Avis <strong>DDFiP</strong> obtenu — Date :
            <input type="date" id="eng-ddfip-date" class="engagement-date" style="margin-left:8px" onchange="saveEngagement('date_avis_ddfip',this.value)" />
          </label>
        </div>
        <div class="engagement-row">
          <input type="checkbox" id="eng-abf" onchange="saveEngagement('avis_abf',this.checked)" />
          <label for="eng-abf">Avis <strong>ABF</strong> (Architecte des Bâtiments de France) — si applicable — Date :
            <input type="date" id="eng-abf-date" class="engagement-date" style="margin-left:8px" onchange="saveEngagement('date_avis_abf',this.value)" />
          </label>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">📄 Génération du dossier</span></div>
      <div class="generation-btns">
        <button class="btn btn-primary" onclick="genererDossierPDF()">📄 Générer le dossier PDF</button>
        <button class="btn btn-green" onclick="genererCourrier('CCPL')">✉️ Courrier CCPL</button>
        <button class="btn btn-green" onclick="genererCourrier('DDFiP')">✉️ Courrier DDFiP</button>
        <button class="btn btn-outline" onclick="exporterZIP()">📦 Exporter le dossier complet (ZIP)</button>
      </div>
      <div style="margin-top:12px" class="alert alert-info">
        <b>ℹ Contenu du dossier PDF :</b> page de garde · présentation commune · engagements · programme des opérations · plan de financement · annexes.<br>
        <b>Pièces à joindre manuellement :</b> plans de localisation, dossier photographique, devis, plans architecturaux, délibération.
      </div>
    </div>
  </div>

  <!-- Tab: Élus -->
  <div id="tab-elus" class="tab-panel">
    <div id="elus-list" style="padding:10px 0">Chargement…</div>
  </div>

  <!-- Tab: Charts -->
  <div id="tab-charts" class="tab-panel">
    <div class="charts-grid">
      <div class="chart-card"><h3>Flux annuels — Dépenses vs Recettes</h3><canvas id="chartFlux"></canvas></div>
      <div class="chart-card">
        <h3>Financement des travaux — qui paie quoi (TTC)</h3>
        <div class="compo-filters">
          <label>Catégorie <select id="compo-cat" onchange="renderCompoChart()"><option value="">Toutes</option></select></label>
          <label>De <select id="compo-an1" data-years onchange="renderCompoChart()"></select>
                 à <select id="compo-an2" data-years onchange="renderCompoChart()"></select></label>
          <div id="compo-sources" class="compo-sources"></div>
        </div>
        <canvas id="chartCompo"></canvas>
        <div id="compo-note" class="compo-note"></div>
      </div>
      <div class="chart-card full"><h3>Solde de trésorerie cumulé</h3><canvas id="chartSolde"></canvas></div>
    </div>
  </div>
</main>

<!-- Modal: Paramètres -->
<div class="modal-overlay" id="modal-params">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">⚙ Paramètres globaux</span>
      <button class="modal-close" onclick="closeModal('modal-params')">✕</button>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Taux TVA défaut (%) <small style="color:#888;font-weight:400">pour les nouveaux items</small></label><input type="number" id="p-taux-tva-defaut" value="10" step="0.5" /></div>
      <div class="form-group"><label>Trésorerie initiale 2026 (€)</label><input type="number" id="p-tresorerie" value="0" step="1000" /></div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="p-taux-fctva">Taux FCTVA (% du TTC) <small style="color:#888;font-weight:400">commun à toutes les versions et à tous les comptes</small></label>
        <input type="number" id="p-taux-fctva" min="0" max="100" step="any" />
        <small id="p-taux-fctva-info" style="color:#888"></small>
      </div>
    </div>
    <div class="form-divider"></div>
    <div class="form-group">
      <label>Version active</label>
      <div style="display:flex;gap:8px;align-items:center">
        <input type="text" id="p-username" maxlength="30" readonly style="background:#f3f4f6;color:#374151;flex:1" />
        <button type="button" class="btn btn-outline btn-sm" onclick="closeModal('modal-params');openUserPicker(false);">Changer…</button>
      </div>
    </div>
    <div class="form-divider"></div>
    <p class="form-section-title">Annuités dette existante par année (€)</p>
    <div class="repartition-grid" id="dette-grid"></div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modal-params')">Annuler</button>
      <button class="btn btn-primary" onclick="saveParams()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- ===================== Modale sélection de version ===================== -->
<div class="modal-overlay locked" id="modal-user-picker">
  <div class="modal" style="max-width:520px">
    <div class="modal-header">
      <span class="modal-title">📁 Choisir une version</span>
      <button class="modal-close" id="user-picker-close" onclick="closeUserPicker()" style="display:none">✕</button>
    </div>
    <p style="font-size:.85rem;color:#555;margin-bottom:14px">
      Chaque version (budget, scénario…) est sauvegardée séparément sur le serveur.
      Sélectionnez une version dans la liste ou créez-en une nouvelle — n'importe quel
      compte connecté peut ouvrir ou modifier n'importe quelle version.
    </p>
    <div id="user-picker-list" style="margin-bottom:14px"><p style="color:#888;font-size:.85rem">Chargement…</p></div>
    <div class="form-divider"></div>
    <div class="form-group">
      <label>Créer une nouvelle version</label>
      <div style="display:flex;gap:8px">
        <input id="new-user-input" maxlength="30" placeholder="ex: Budget 2027" style="flex:1;padding:6px 9px;border:1px solid #dde1e7;border-radius:6px;font-size:.85rem" onkeydown="if(event.key==='Enter')createNewUser()" />
        <button class="btn btn-primary" onclick="createNewUser()">+ Créer</button>
      </div>
      <small style="color:#6b7280;font-size:.72rem;margin-top:4px">Lettres, chiffres, tirets — 30 caractères max.</small>
    </div>
  </div>
</div>

<!-- Modal: Item -->
<div class="modal-overlay" id="modal-item">
  <div class="modal modal-large">
    <div class="modal-header">
      <div style="display:flex;align-items:center;gap:10px">
        <span class="modal-title" id="item-modal-title">Ajouter un item</span>
        <span id="item-completude-badge" class="completude-item-badge ci-insuffisant" style="display:none"></span>
      </div>
      <button class="modal-close" onclick="closeModal('modal-item')">✕</button>
    </div>
    <input type="hidden" id="edit-item-id" />

    <!-- Section 1 : Identification -->
    <details class="item-section" open>
      <summary>📋 Identification</summary>
      <div class="item-section-body">
        <div class="form-row">
          <div class="form-group"><label>Catégorie</label>
            <select id="f-cat"></select>
          </div>
          <div class="form-group"><label>Statut</label>
            <select id="f-statut">
              <option value="à valider">⏳ À valider</option>
              <option value="validé">✓ Validé</option>
              <option value="en cours">▶ En cours</option>
              <option value="réalisé">✅ Réalisé</option>
            </select>
          </div>
        </div>
        <div class="form-row full">
          <div class="form-group"><label>Description de l'item<span class="required-star">*</span></label><input type="text" id="f-item" placeholder="Ex : Rue de l'Exemple" /></div>
        </div>
        <div class="form-row full">
          <div class="form-group">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="checkbox" id="f-actif" checked />
              <span><strong>Item actif</strong> — décochez pour exclure cet item des calculs (dépenses, subventions, FCTVA) et du dossier CoR sans le supprimer</span>
            </label>
          </div>
        </div>
      </div>
    </details>

    <!-- Section 2 : Budget et financement -->
    <details class="item-section" open>
      <summary>💰 Budget et financement</summary>
      <div class="item-section-body">
        <div class="form-row">
          <div class="form-group"><label>Coût total HT (€)<span class="required-star">*</span></label><input type="number" id="f-cout" min="0" step="500" oninput="updateSubvPreview();checkEcheancierBalance()" /></div>
          <div class="form-group"><label>Taux TVA (%)</label><input type="number" id="f-taux-tva" min="0" max="100" step="0.5" placeholder="ex : 10" /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Année de la dépense</label>
            <select id="f-annee-dep" data-years onchange="onAnneDepChange()"></select>
          </div>
          <div></div>
        </div>
        <div class="form-row full">
          <div class="form-group">
            <label>Rattachement Contrat Rural</label>
            <div class="contrat-radio-group" id="contrat-radios"></div>
            <div id="contrat-year-warning" style="display:none;background:#fef9c3;color:#854d0e;border:1px solid #fde68a;border-radius:4px;padding:6px 10px;margin-top:4px;font-size:0.78rem"></div>
          </div>
        </div>
        <div class="form-row" style="align-items:center;margin-top:4px">
          <div class="form-group">
            <label class="checkbox-row"><input type="checkbox" id="f-fctva" checked /> Éligible FCTVA</label>
          </div>
          <div></div>
        </div>
        <div id="cor-details" style="display:none">
          <div id="subv-preview" class="subv-preview"></div>
          <div class="form-row">
            <div class="form-group">
              <label>Année de versement subvention CoR
                <span style="font-weight:400;font-size:0.78rem;margin-left:8px">
                  <input type="checkbox" id="f-subv-override" onchange="onSubvOverrideChange()" style="margin-right:3px;vertical-align:middle">personnaliser
                </span>
              </label>
              <select id="f-annee-subv" data-years disabled style="opacity:0.6" onchange="updateSubvPreview()"></select>
            </div>
            <div class="form-group"><label>% acompte à notification</label>
              <input type="number" id="f-acompte-pct" min="0" max="100" value="0" step="5" oninput="onAcompteChange()" />
            </div>
          </div>
          <div id="acompte-row" class="form-row" style="display:none">
            <div class="form-group"><label>Année versement acompte</label>
              <select id="f-annee-acompte" data-years></select>
            </div>
            <div></div>
          </div>
        </div>
      </div>
    </details>

    <!-- Section 3 : Description technique -->
    <details class="item-section">
      <summary>📐 Description technique</summary>
      <div class="item-section-body">
        <div class="form-row full">
          <div class="form-group"><label>Description technique<span class="required-star">*</span></label>
            <textarea id="f-desc-tech" rows="3" placeholder="Nature des travaux, matériaux, procédés techniques…"></textarea>
          </div>
        </div>
        <div class="form-row full">
          <div class="form-group"><label>Objectifs et besoins</label>
            <textarea id="f-objectifs" rows="2" placeholder="Pourquoi cette opération est-elle nécessaire ?"></textarea>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Insertion paysagère / urbanisme</label>
            <textarea id="f-insertion" rows="2" placeholder="Intégration dans le cadre bâti, respect du PLU…"></textarea>
          </div>
          <div class="form-group"><label>Niveau d'études atteint <small style="color:#888;font-weight:400">(devis requis à partir d'APS)</small></label>
            <select id="f-niveau-etudes">
              <option value="">Non précisé</option>
              <option value="esquisse">Esquisse</option>
              <option value="APS">APS — Avant-Projet Sommaire</option>
              <option value="APD">APD — Avant-Projet Définitif</option>
              <option value="PRO">PRO — Projet</option>
              <option value="DCE">DCE — Dossier de Consultation des Entreprises</option>
            </select>
          </div>
        </div>
        <div class="form-row full">
          <div class="form-group">
            <label>📷 Photos du site (état actuel) <small style="color:#888;font-weight:400">(JPG, PNG, GIF, WebP · max 10 Mo)</small></label>
            <div id="f-photos-list" class="fichiers-list"></div>
            <label class="btn btn-outline btn-sm upload-label" style="margin-top:8px;display:inline-block">
              📎 Ajouter des photos
              <input type="file" id="f-photos-upload-input" multiple accept="image/*" style="display:none" onchange="uploadItemFiles(this, 'photos')">
            </label>
            <span id="f-photos-upload-progress" style="display:none;font-size:.8rem;color:#666;margin-left:10px"></span>
          </div>
        </div>
        <div class="form-row full">
          <div class="form-group">
            <label>📄 Devis et documents techniques <small style="color:#888;font-weight:400">(à partir d'APS — PDF, JPG, PNG · max 10 Mo)</small></label>
            <div id="f-devis-list" class="fichiers-list"></div>
            <label class="btn btn-outline btn-sm upload-label" style="margin-top:8px;display:inline-block">
              📎 Ajouter des devis/documents
              <input type="file" id="f-devis-upload-input" multiple accept=".pdf,image/*" style="display:none" onchange="uploadItemFiles(this, 'devis')">
            </label>
            <span id="f-devis-upload-progress" style="display:none;font-size:.8rem;color:#666;margin-left:10px"></span>
          </div>
        </div>
        <div class="form-row full" style="margin-top:4px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.9rem;color:#555">
            <input type="checkbox" id="f-sans-emprise" onchange="onSansEmpriseChange()">
            Opération sans emprise physique (dispense de photo)
            <small style="color:#888">(ex : achat matériel, prestation intellectuelle)</small>
          </label>
        </div>
        <div id="item-manques-alert" style="display:none;margin-top:8px"></div>
      </div>
    </details>

    <!-- Section 4 : Performance énergétique -->
    <details class="item-section">
      <summary>⚡ Performance énergétique (bâtiment)</summary>
      <div class="item-section-body">
        <div class="form-row">
          <div class="form-group"><label>Niveau visé (ex : RE2020, BBC…)</label><input type="text" id="f-pe-niveau" placeholder="Ex : RE2020" /></div>
          <div class="form-group"><label>Isolation</label><input type="text" id="f-pe-isolation" placeholder="Ex : ITE, combles R=7…" /></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Chauffage</label><input type="text" id="f-pe-chauffage" placeholder="Ex : PAC air/eau, granulés…" /></div>
          <div class="form-group"><label>Énergies renouvelables</label><input type="text" id="f-pe-enr" placeholder="Ex : panneaux PV, solaire thermique…" /></div>
        </div>
      </div>
    </details>

    <!-- Section 5 : Accès et abords -->
    <details class="item-section">
      <summary>🚗 Accès et abords (nouvel équipement)</summary>
      <div class="item-section-body">
        <div class="form-row full">
          <div class="form-group"><label>Description des accès et abords</label>
            <textarea id="f-acces" rows="3" placeholder="Stationnement, cheminements piétons, accès PMR, espaces verts…"></textarea>
          </div>
        </div>
      </div>
    </details>

    <!-- Section 6 : Échéancier détaillé -->
    <details class="item-section">
      <summary>📅 Échéancier détaillé<span class="required-star">*</span></summary>
      <div class="item-section-body">
        <table class="echeancier-table">
          <thead><tr><th style="width:30%">Phase</th><th style="width:22%">Début (mm/aaaa)</th><th style="width:22%">Fin (mm/aaaa)</th><th style="width:20%">Montant HT (€)</th><th style="width:6%"></th></tr></thead>
          <tbody id="echeancier-tbody"></tbody>
        </table>
        <button class="btn btn-outline btn-sm" onclick="addEcheancierRow()" style="margin-top:6px">+ Ajouter une phase</button>
        <div id="echeancier-warn" class="echeancier-warn" style="display:none"></div>
        <p style="font-size:.78rem;color:#666;margin-top:6px">Indicatif (dossier PDF) : le plan de financement impute toute la dépense sur l'<b>année de dépense</b> de l'item. Pour étaler une opération sur deux exercices, créez deux items.</p>
      </div>
    </details>

    <!-- Section 7 : Coûts de fonctionnement -->
    <details class="item-section">
      <summary>⚙ Coûts de fonctionnement<span class="required-star">*</span></summary>
      <div class="item-section-body">
        <div class="form-row">
          <div class="form-group"><label>Coût annuel de fonctionnement estimé (€)<span class="required-star">*</span></label>
            <input type="number" id="f-cout-fonct" min="0" step="100" placeholder="0" />
          </div>
          <div></div>
        </div>
        <div class="form-row full">
          <div class="form-group"><label>Détail des coûts de fonctionnement</label>
            <textarea id="f-detail-fonct" rows="2" placeholder="Personnel, énergie, entretien, assurance…"></textarea>
          </div>
        </div>
      </div>
    </details>

    <!-- Section 8 : Localisation -->
    <details class="item-section">
      <summary>📍 Localisation<span class="required-star">*</span></summary>
      <div class="item-section-body">
        <div class="form-row full">
          <div class="form-group"><label>Adresse ou lieu-dit<span class="required-star">*</span></label>
            <input type="text" id="f-loc-adresse" placeholder="Ex : Rue de l'Exemple, Courson-Monteloup" />
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Référence cadastrale (section + parcelle)</label>
            <input type="text" id="f-loc-parcelle" placeholder="Ex : AB 0045" />
          </div>
          <div></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Latitude (décimal)</label><input type="number" id="f-loc-lat" step="0.000001" placeholder="Ex : 48.5864" /></div>
          <div class="form-group"><label>Longitude (décimal)</label><input type="number" id="f-loc-lon" step="0.000001" placeholder="Ex : 2.0722" /></div>
        </div>
      </div>
    </details>

    <!-- Section 9 : Contexte réglementaire -->
    <details class="item-section">
      <summary>⚖ Contexte réglementaire</summary>
      <div class="item-section-body">
        <div class="form-row">
          <div class="form-group">
            <label class="checkbox-row"><input type="checkbox" id="f-abf" /> Périmètre ABF (Architecte des Bâtiments de France)</label>
          </div>
          <div class="form-group"><label>Zone protégée (si applicable)</label>
            <input type="text" id="f-zone-protegee" placeholder="Ex : ZPPAUP, site classé…" />
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Date du 1er contrat prestataire</label>
            <input type="date" id="f-date-prest" />
          </div>
          <div class="form-group">
            <label class="checkbox-row" style="margin-top:22px"><input type="checkbox" id="f-travaux-demarres" /> Travaux déjà démarrés</label>
          </div>
        </div>
      </div>
    </details>

    <!-- Section 10 : Notes -->
    <details class="item-section">
      <summary>📝 Notes</summary>
      <div class="item-section-body">
        <div class="form-row full">
          <div class="form-group"><textarea id="f-notes" rows="3" placeholder="Informations complémentaires…"></textarea></div>
        </div>
      </div>
    </details>

    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modal-item')">Annuler</button>
      <button class="btn btn-primary" onclick="saveItem()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- Modal: Emprunt -->
<div class="modal-overlay" id="modal-emprunt">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title" id="emprunt-modal-title">Ajouter un emprunt</span>
      <button class="modal-close" onclick="closeModal('modal-emprunt')">✕</button>
    </div>
    <input type="hidden" id="edit-emp-id" />
    <div class="form-row">
      <div class="form-group"><label>Nom</label><input type="text" id="e-nom" placeholder="Ex : Emprunt voirie 2027" /></div>
      <div class="form-group"><label>Montant (€)</label><input type="number" id="e-montant" min="0" step="1000" /></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Année de souscription</label>
        <select id="e-annee" data-years></select>
      </div>
      <div class="form-group"><label>Mois de souscription</label>
        <select id="e-mois"><option value="1">Janvier</option><option value="2">Février</option><option value="3">Mars</option><option value="4">Avril</option><option value="5">Mai</option><option value="6">Juin</option><option value="7">Juillet</option><option value="8">Août</option><option value="9">Septembre</option><option value="10">Octobre</option><option value="11">Novembre</option><option value="12">Décembre</option></select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Durée (années)</label><input type="number" id="e-duree" min="1" max="30" value="15" /></div>
      <div class="form-group"><label>Taux annuel (%)</label><input type="number" id="e-taux" min="0" max="20" step="0.1" value="3.5" /></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Type d'amortissement</label>
        <select id="e-type"><option value="annuites_constantes">Annuités constantes</option><option value="amort_constant">Amortissement constant</option></select>
      </div>
      <div class="form-group"><label>Différé (années)</label>
        <select id="e-differe"><option value="0">Aucun</option><option value="1">1 an</option><option value="2">2 ans</option><option value="3">3 ans</option><option value="4">4 ans</option><option value="5">5 ans</option></select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modal-emprunt')">Annuler</button>
      <button class="btn btn-primary" onclick="saveEmprunt()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<!-- Modal: Contrat -->
<div class="modal-overlay" id="modal-contrat">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title" id="contrat-modal-title">Modifier le contrat</span>
      <button class="modal-close" onclick="closeModal('modal-contrat')">✕</button>
    </div>
    <input type="hidden" id="edit-contrat-id" />
    <div class="form-row">
      <div class="form-group"><label>Nom</label><input type="text" id="c-nom" placeholder="Ex : CoR 1" /></div>
      <div class="form-group"><label>Couleur</label><input type="color" id="c-couleur" value="#2e7d32" style="height:36px;padding:2px 4px" /></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Année de début</label><select id="c-annee-debut" data-years></select></div>
      <div class="form-group"><label>Année de fin</label><select id="c-annee-fin" data-years></select></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Plafond (€)</label><input type="number" id="c-plafond" min="0" step="10000" value="500000" /></div>
      <div class="form-group"><label>Taux subvention (%)</label><input type="number" id="c-taux" min="0" max="100" step="1" value="70" /></div>
    </div>
    <div class="form-divider"></div>
    <p class="form-section-title">Contexte du Contrat Rural</p>
    <div class="form-row full">
      <div class="form-group"><label>Enjeux stratégiques du contrat</label>
        <textarea id="c-enjeux" rows="3" placeholder="Objectifs de la municipalité, enjeux de développement durable, attractivité…"></textarea>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Date de délibération<span class="required-star">*</span></label><input type="date" id="c-delib-date" /></div>
      <div class="form-group"><label>Numéro de délibération</label><input type="text" id="c-delib-num" placeholder="Ex: 2026-04-15-01" /></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modal-contrat')">Annuler</button>
      <button class="btn btn-primary" onclick="saveContrat()">✓ Enregistrer</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-categories">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title">⚙ Gérer les catégories</span>
      <button class="modal-close" onclick="closeModal('modal-categories')">✕</button>
    </div>
    <p style="font-size:.85rem;color:#666;margin:0 0 12px">Renommez en cliquant sur le nom · La suppression est bloquée si des items utilisent la catégorie.</p>
    <table style="width:100%;border-collapse:collapse">
      <thead><tr style="font-size:.8rem;color:#888;border-bottom:1px solid #eee">
        <th style="text-align:left;padding:4px 8px">Catégorie</th>
        <th style="text-align:center;padding:4px 8px">Items</th>
        <th style="width:40px"></th>
      </tr></thead>
      <tbody id="categories-tbody"></tbody>
    </table>
    <div style="display:flex;gap:8px;margin-top:16px">
      <input type="text" id="new-categorie-input" placeholder="Nouvelle catégorie…" style="flex:1"
             onkeydown="if(event.key==='Enter')addCategorie()">
      <button class="btn btn-green" onclick="addCategorie()">+ Ajouter</button>
    </div>
    <div class="modal-footer" style="margin-top:12px">
      <button class="btn btn-primary" onclick="closeModal('modal-categories')">Fermer</button>
    </div>
  </div>
</div>

<footer>Mairie de Courson-Monteloup · Contrats Ruraux 2026–2033</footer>

<script>
const ANNEES = [2026,2027,2028,2029,2030,2031,2032,2033];
const COULEUR_HORS_COR = "#9ca3af";

/* ===== ZONE COMMUNE ===== */
const DEFAULT_COMMUNE = {
  nom:"Courson-Monteloup", code_postal:"91680", code_insee:"91186",
  departement:"Essonne", region:"Île-de-France",
  epci:"Communauté de Communes du Pays de Limours",
  population:0, superficie_km2:0,
  presentation_generale:"", contexte_territorial:"",
  documents_urbanisme:{type:"",date_approbation:"",en_revision:false},
  maire:{nom:"",prenom:"",courriel:"",telephone:""},
  adresse_mairie:{voie:"",cp:"",ville:"Courson-Monteloup"}
};

/* ===== ZONE ITEM ENRICHI ===== */
const DEFAULT_ITEM_FIELDS = {
  description_technique:"", objectifs_besoins:"", insertion_paysage_urbanisme:"",
  performance_energetique:{niveau_vise:"",isolation:"",chauffage:"",enr:""},
  acces_abords:"", niveau_etudes:"", echeancier_phases:[],
  cout_fonctionnement_annuel:null, detail_fonctionnement:"",
  localisation:{adresse:"",parcelle_cadastrale:"",latitude:null,longitude:null},
  contexte_abf:false, zone_protegee:"",
  photos:[], devis:[], pieces_jointes:[],
  date_premier_contrat_prestataire:"", travaux_demarres:false,
  sans_emprise_physique:false,
  taux_tva:null,
  actif:true
};

const INIT_ITEMS = [
  // Exemples fictifs : les vraies données sont en base, jamais dans le code.
  {id:"i01",categorie:"Routes",item:"Exemple : réfection de voirie",cout_ht:10000,annee_depense:2027,contrat_id:"cor1",annee_subvention_cor:"2028",acompte_pct:0,annee_acompte:null,fctva:true,statut:"à valider",notes:""},
  {id:"i02",categorie:"Mairie divers",item:"Exemple : travaux de bâtiment",cout_ht:20000,annee_depense:2028,contrat_id:"cor1",annee_subvention_cor:"2029",acompte_pct:0,annee_acompte:null,fctva:true,statut:"à valider",notes:""},
  {id:"i03",categorie:"Éclairage",item:"Exemple : éclairage public",cout_ht:30000,annee_depense:2029,contrat_id:null,annee_subvention_cor:null,acompte_pct:0,annee_acompte:null,fctva:true,statut:"à valider",notes:""},
];

const INIT_CATEGORIES = ["Routes","Éclairage","Mairie divers","Cour Oasis","École bâtiment","Biodiversité","Chemin cyclable","Parc de loisirs","MAM","Salle polyvalente","Autre"];

var state = {
  version:"3.0",
  commune:JSON.parse(JSON.stringify(DEFAULT_COMMUNE)),
  contrats:[{id:"cor1",nom:"CoR 1",couleur:"#2e7d32",annee_debut:2026,annee_fin:2031,plafond:500000,taux:0.70,enjeux_strategiques:"",date_deliberation_cor:"",numero_deliberation_cor:"",engagements:{}}],
  parametres:{taux_fctva:0.16404,taux_tva_defaut:0.10,tresorerie_initiale:0,dette_existante:Object.fromEntries(ANNEES.map(a=>[a,0])),engagements:{}},
  categories:[...INIT_CATEGORIES],
  items:JSON.parse(JSON.stringify(INIT_ITEMS)),
  emprunts:[{id:"ia9r4sk",nom:"Exemple de prêt",montant:100000,annee_souscription:2027,mois_souscription:1,duree_ans:10,taux:3,type:"annuites_constantes"}],
  virement_fonctionnement:{2026:0,2027:0,2028:0,2029:0,2030:0,2031:0,2032:0,2033:0},
  ui:{planSubvDeploye:false, userName:'', dossierContratId:'cor1'}
};
let charts={};

/* ---- Utilitaires ---- */
const fmt = n => typeof n==='number' ? n.toLocaleString("fr-FR",{maximumFractionDigits:0})+" €" : "—";
const fmtN = n => typeof n==='number' ? n.toLocaleString("fr-FR",{maximumFractionDigits:0}) : "0";
const esc = s => String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
const uid = () => 'i'+Math.random().toString(36).slice(2,8);
const slugify = s => s.replace(/\s+/g,"_").toLowerCase();
// Révocation différée : révoquer tout de suite peut annuler le téléchargement (Safari).
function triggerDownload(url,filename){const a=document.createElement("a");a.href=url;a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(url),60000);}
let itemSort={col:null,dir:1};
function sortCol(col){if(itemSort.col===col)itemSort.dir*=-1;else{itemSort.col=col;itemSort.dir=1;}renderItemsTab();}

/* ---- API serveur ---- */
const API_URL   = 'api/state.php';
// Identité fournie par le portail (session /apps/) — plus de jeton statique.
// CSRF_TOKEN est capturé au chargement (voir la vérification de session en fin
// de fichier) puis renvoyé sur chaque écriture (POST) via X-CSRF-Token.
let CSRF_TOKEN = null;
const userParam = () => `?user=${encodeURIComponent(state.ui.userName||'')}`;
// Verrouillage optimiste : révision de l'état serveur chargé ('' = version pas
// encore créée sur le serveur, null = jamais chargé avec succès).
// Invariant : AUCUNE écriture serveur tant que serverRev===null — sans révision
// de base, le serveur ne peut pas détecter qu'on écraserait une version plus récente.
// var (pas let) : exposé sur window pour le test runner.
var serverRev=null;
var conflitServeur=false;
// Des modifications de cet onglet n'ont pas (encore) atteint le serveur.
// Mémorisé dans localStorage (copie par onglet, voir ecrireCopieNonEnvoyee) pour
// survivre à un rechargement : loadState propose alors de garder l'une ou l'autre version.
var nonSynchro=false;
// null | 'cache' (copie locale affichée, serveur injoignable) | 'usine' (données d'exemple)
var modeSecours=null;
let saveChain=Promise.resolve();
// Journal des envois (voir envoyerAuServeur) : ~13 octets par identifiant, 2 000 ≈ 26 Ko.
const JOURNAL_MAX=2000;
let sauvegardesEnCours=0;

// Les sauvegardes sont SÉRIALISÉES : la suivante part avec la révision renvoyée
// par la précédente. Deux sauvegardes rapprochées (champ modifié puis clic sur
// « Sauvegarder ») ne déclenchent donc plus de faux conflit 409.
function saveToServer(){
  sauvegardesEnCours++;
  const p=saveChain.then(()=>envoyerAuServeur(false));
  saveChain=p.catch(()=>false).finally(()=>{sauvegardesEnCours--;});
  return p;
}

async function envoyerAuServeur(retenteCsrf){
  if(conflitServeur){marquerNonSynchro('conflit');return false;}
  if(serverRev===null){marquerNonSynchro(modeSecours==='usine'?'usine':'chargement');return false;}
  try{
    // userName n'est pas sérialisé sur le serveur (identité client uniquement)
    const {userName:_ignore, ...uiSansUser}=state.ui||{};
    // Chaque envoi porte un identifiant, ajouté au journal des JOURNAL_MAX derniers envois
    // stocké DANS l'état : une copie locale dont l'identifiant figure dans la version
    // serveur est arrivée (même si l'onglet a été fermé avant la réponse).
    const envoiId=Math.random().toString(36).slice(2,12);
    const journal=[...(state.journalEnvois||[]),envoiId].slice(-JOURNAL_MAX);
    const data={...state,ui:uiSansUser,journalEnvois:journal,lastModified:new Date().toISOString().slice(0,10)};
    if(modeSecours!=='usine')ecrireCopieNonEnvoyee('envoi',envoiId);
    // 'none' plutôt qu'une valeur vide : un en-tête vide peut être supprimé en route.
    const headers={'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN,'X-Base-Rev':serverRev===''?'none':serverRev};
    if(remplacementChoisi)headers['X-Remplace-Version']='1';
    const resp=await fetch(API_URL+userParam(),{method:'POST',headers,credentials:'include',body:JSON.stringify(data)});
    if(resp.status===409){
      conflitServeur=true;
      marquerNonSynchro('conflit');
      alert("⚠ Conflit de sauvegarde : ce dossier a été modifié depuis un autre onglet ou appareil.\n\nVos modifications ne sont plus envoyées au serveur pour ne pas écraser l'autre version. Elles restent enregistrées sur cet ordinateur.\nRechargez la page : vous pourrez choisir la version à garder, l'autre sera conservée en copie de secours.");
      return false;
    }
    // Jeton CSRF périmé (reconnexion dans un autre onglet) : on le rafraîchit une fois
    if(resp.status===403 && !retenteCsrf && await rafraichirSession())return envoyerAuServeur(true);
    if(!resp.ok){
      const e=await resp.json().catch(()=>({}));
      console.warn('Sauvegarde serveur échouée:',e.error||resp.status);
      marquerNonSynchro(resp.status===401||resp.status===403?'session':'serveur');
      return false;
    }
    const j=await resp.json().catch(()=>({}));
    if(j&&j.rev!==undefined)serverRev=j.rev;
    state.journalEnvois=journal;
    remplacementChoisi=false;
    marquerSynchro();
    return true;
  }catch(err){console.warn('Serveur hors-ligne:',err.message);marquerNonSynchro('reseau');return false;}
}

// Recharge l'identité portail (nouveau jeton CSRF après reconnexion).
async function rafraichirSession(){
  try{
    const r=await fetch('/apps/portail/api/portail.php?action=me',{credentials:'include'});
    if(!r.ok)return false;
    const me=await r.json();
    if(!me||!me.compte)return false;
    CSRF_TOKEN=me.csrf_token;
    return true;
  }catch(e){return false;}
}

// Retourne {ok:true,data} (data=null si la version n'existe pas encore)
// ou {ok:false,data:null} si le serveur est injoignable / en erreur
// ({ok:false,collision:true} si le nom ne diffère d'une version existante que par la casse/les accents).
// La distinction est essentielle : "pas de fichier" ≠ "erreur transitoire".
async function loadFromServer(user){
  const u=(user!==undefined)?user:(state.ui.userName||'');
  try{
    const resp=await fetch(API_URL+`?user=${encodeURIComponent(u)}`,{credentials:'include'});
    if(!resp.ok){
      const e=await resp.json().catch(()=>({}));
      return{ok:false,data:null,collision:e&&e.error==='NameCollision',existant:e&&e.existing};
    }
    const data=await resp.json();
    const r=(resp.headers&&resp.headers.get)?resp.headers.get('X-State-Rev'):null;
    const maj=(resp.headers&&resp.headers.get)?resp.headers.get('X-State-Updated'):null;
    // Version inexistante : révision de base '' (création). Sinon, la révision est obligatoire.
    serverRev=(r!==null&&r!==undefined)?r:(data===null?'':null);
    return{ok:true,data,majServeur:maj||null};
  }catch(err){console.warn('Serveur hors-ligne:',err.message);return{ok:false,data:null};}
}

/* ---- Taux FCTVA commun à toutes les versions (api/parametres.php) ----
   Gardé HORS de state : l'y recopier modifierait chaque version à l'ouverture et
   ferait passer une copie locale pour différente du serveur (voir memeContenu).
   var (pas let) : exposés sur window pour le test runner. */
const API_PARAMETRES='api/parametres.php';
var tauxFctvaCommun=null;  // null = jamais modifié → taux enregistré dans la version
var tauxFctvaLu=false;     // false = lecture pas faite ou échouée → champ verrouillé
var tauxFctvaTrace=null;   // {le, par} : dernière modification
const tauxFctva=()=>tauxFctvaCommun??state.parametres.taux_fctva??0.16404;
// 0.16404 → 16.404 (pour un champ) ; l'arrondi efface les résidus de calcul flottant.
const tauxFctvaPct=()=>+(tauxFctva()*100).toFixed(6);
function retenirTauxFctva(j){
  tauxFctvaCommun=(j&&typeof j.taux_fctva==='number')?j.taux_fctva:null;
  tauxFctvaTrace=(j&&j.modifie_le)?{le:j.modifie_le,par:j.modifie_par}:null;
  tauxFctvaLu=true;
}
async function chargerTauxFctva(){
  try{
    const resp=await fetch(API_PARAMETRES,{credentials:'include'});
    if(!resp.ok)throw new Error('HTTP '+resp.status);
    retenirTauxFctva(await resp.json());
  }catch(err){console.warn('Taux FCTVA commun illisible:',err.message);}
}
// Retourne null si le taux est enregistré, sinon le motif de l'échec.
async function enregistrerTauxFctva(taux,retenteCsrf){
  try{
    const resp=await fetch(API_PARAMETRES,{method:'POST',credentials:'include',
      headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF_TOKEN},body:JSON.stringify({taux_fctva:taux})});
    // Jeton CSRF périmé (reconnexion dans un autre onglet) : on le rafraîchit une fois
    if(resp.status===403&&!retenteCsrf&&await rafraichirSession())return enregistrerTauxFctva(taux,true);
    const j=await resp.json().catch(()=>({}));
    if(!resp.ok)return j.error||('HTTP '+resp.status);
    retenirTauxFctva(j);
    return null;
  }catch(err){return err.message;}
}

/* ---- Persistance localStorage ---- */
// Clé PAR UTILISATEUR : la clé globale historique ("contrat_rural_state")
// faisait fuiter les données d'un élu vers l'autre sur un même navigateur.
// Cette copie est un simple CACHE, partagé par les onglets : elle n'est jamais
// utilisée pour décider qu'une saisie n'a pas été envoyée (voir copies non envoyées).
const stateStorageKey=()=>"contrat_rural_state:"+(state.ui.userName||"");
function saveLocal(){
  // Données d'exemple affichées faute de serveur : on n'en fait pas une copie locale,
  // qui pourrait plus tard concurrencer la vraie version.
  if(modeSecours==='usine')return;
  try{localStorage.setItem(stateStorageKey(),JSON.stringify(state));}
  catch(err){console.error("Erreur sauvegarde locale:",err);}
}
function saveState(){
  saveLocal();
  // Écriture préalable : la copie « non envoyée » de CET onglet existe avant même
  // l'envoi (onglet fermé, plantage, session expirée pendant l'envoi : rien n'est perdu).
  if(modeSecours!=='usine'&&!ecrireCopieNonEnvoyee(nonSynchro?'attente':'envoi'))afficherBandeauSynchro('quota');
  saveToServer();
}

/* ---- Copies non envoyées (une par onglet) ----
   contrat_rural_unsynced:<version>:<onglet> = {state, depuis, maj, raison}.
   Une par onglet : avec une seule copie partagée, un autre onglet ouvert sur la
   même version l'écrasait ou l'effaçait (revue du 11/10/2026). Supprimée par
   l'onglet qui l'a écrite quand le serveur a confirmé ; sinon proposée au
   prochain chargement de la version. */
const ONGLET_ID=Math.random().toString(36).slice(2,10);
const prefixeNonEnvoye=u=>"contrat_rural_unsynced:"+(u!==undefined?u:(state.ui.userName||""))+":";
const cleNonEnvoye=()=>prefixeNonEnvoye()+ONGLET_ID;
// Le prochain envoi remplace délibérément la version serveur (choix de l'élu,
// import) : le serveur épingle alors la version écrasée (jamais purgée).
var remplacementChoisi=false;

function ecrireCopieNonEnvoyee(raison,envoiId){
  try{
    const prev=JSON.parse(localStorage.getItem(cleNonEnvoye())||'null');
    const maintenant=new Date().toISOString();
    const val=JSON.stringify({depuis:(prev&&prev.depuis)||maintenant,maj:maintenant,raison,envoiId:envoiId||null,state});
    try{localStorage.setItem(cleNonEnvoye(),val);}
    catch(e){liberePlaceLocale();localStorage.setItem(cleNonEnvoye(),val);}
    return true;
  }catch(e){console.error("Copie locale non envoyée impossible:",e);return false;}
}
function marquerNonSynchro(raison){
  if(modeSecours==='usine'){afficherBandeauSynchro(raison);return;}
  nonSynchro=true;
  afficherBandeauSynchro(ecrireCopieNonEnvoyee(raison)?raison:'quota');
}
function marquerSynchro(){
  nonSynchro=false;
  try{localStorage.removeItem(cleNonEnvoye());}catch(e){}
  afficherBandeauSynchro(null);
}
// Toutes les copies non envoyées de la version (tous onglets), la plus récente d'abord.
function lireCopiesNonEnvoyees(u){
  const prefixe=prefixeNonEnvoye(u),out=[];
  try{
    for(let k=0;k<localStorage.length;k++){
      const cle=localStorage.key(k);
      if(!cle||!cle.startsWith(prefixe))continue;
      try{const c=JSON.parse(localStorage.getItem(cle));if(c&&c.state&&c.state.items)out.push({...c,cle});}catch(e){}
    }
  }catch(e){}
  return out.sort((a,b)=>String(b.maj).localeCompare(String(a.maj)));
}
// Même contenu métier (hors ui, identité et date de modification) ?
function memeContenu(a,b){
  const canon=x=>JSON.stringify(['commune','contrats','parametres','items','categories','emprunts','virement_fonctionnement'].map(k=>x?x[k]??null:null));
  try{return canon(a)===canon(b);}catch(e){return false;}
}
// Conserve les copies qu'on s'apprête à abandonner : dans ce navigateur (5 dernières
// par version) ET en fichier téléchargé (la plus récente : un seul téléchargement,
// les navigateurs bloquent les téléchargements multiples).
// Clé : contrat_rural_secours:<version>:<horodatage ISO>:<aléa> (pas de « : » dans un nom de version).
const horodatageSecours=cle=>cle.split(':')[2]||'';
function liberePlaceLocale(){
  // 1) les caches des AUTRES versions (simples caches, ils ne font pas foi)
  try{
    const caches=[];for(let k=0;k<localStorage.length;k++){const c=localStorage.key(k);if(c&&c.startsWith("contrat_rural_state:")&&c!==stateStorageKey())caches.push(c);}
    caches.forEach(c=>localStorage.removeItem(c));
    if(caches.length)return;
  }catch(e){}
  // 2) sinon, les copies de secours les plus ANCIENNES (ordre chronologique, toutes versions)
  try{
    const sec=[];for(let k=0;k<localStorage.length;k++){const c=localStorage.key(k);if(c&&c.startsWith("contrat_rural_secours:"))sec.push(c);}
    sec.sort((a,b)=>horodatageSecours(a).localeCompare(horodatageSecours(b)));
    sec.slice(0,Math.max(1,sec.length-2)).forEach(c=>localStorage.removeItem(c));
  }catch(e){}
}
function sauvegarderCopiesSecours(etats){
  if(!etats||!etats.length)return;
  const prefixe="contrat_rural_secours:"+(state.ui.userName||"")+":";
  let dernierJson=null,dernierHoro=null;
  etats.forEach(etat=>{
    const horo=new Date().toISOString().replace(/[:.]/g,'-').slice(0,23);
    const json=JSON.stringify({...etat,copieSecours:horo});
    const cle=prefixe+horo+":"+Math.random().toString(36).slice(2,6);
    try{localStorage.setItem(cle,json);}
    catch(e){liberePlaceLocale();try{localStorage.setItem(cle,json);}catch(e2){console.error("Copie de secours locale impossible:",e2);}}
    if(!dernierJson){dernierJson=json;dernierHoro=horo;}
  });
  try{
    const miennes=[];for(let k=0;k<localStorage.length;k++){const c=localStorage.key(k);if(c&&c.startsWith(prefixe))miennes.push(c);}
    miennes.sort((a,b)=>horodatageSecours(a).localeCompare(horodatageSecours(b)));
    miennes.slice(0,Math.max(0,miennes.length-5)).forEach(c=>localStorage.removeItem(c));
  }catch(e){}
  try{triggerDownload(URL.createObjectURL(new Blob([dernierJson],{type:"application/json"})),`contrat_rural_secours_${slugify(state.ui.userName||'partage')}_${dernierHoro}.json`);}catch(e){}
}
function sauvegarderCopieSecours(etat){sauvegarderCopiesSecours([etat]);}
const fmtDateHeure=d=>{try{return new Date(d).toLocaleString('fr-FR',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});}catch(e){return '?';}};

// Applique la version serveur chargée, SAUF si ce navigateur détient des
// modifications jamais confirmées par le serveur pour cette version : on demande
// alors laquelle garder. Rien n'est perdu : la version locale écartée est copiée
// (navigateur + fichier), la version serveur écartée est épinglée sur le serveur.
// Retourne 'local' si une version locale a été gardée (à renvoyer au serveur).
function integrerVersionServeur(data,majServeur){
  const dataValide=!!(data&&data.items&&data.parametres);
  const maintenant=Date.now();
  const journalServeur=dataValide&&Array.isArray(data.journalEnvois)?data.journalEnvois:[];
  let dataMigree=null;
  try{if(dataValide)dataMigree=migrateState(JSON.parse(JSON.stringify(data)));}catch(e){}
  let copies=lireCopiesNonEnvoyees().filter(c=>{
    // Déjà arrivée sur le serveur (onglet fermé avant la réponse) : son envoi figure
    // dans le journal de la version serveur, ou le contenu est identique.
    if(dataValide&&((c.envoiId&&journalServeur.includes(c.envoiId))||memeContenu(c.state,data)||(dataMigree&&memeContenu(c.state,dataMigree)))){
      if(c.cle!==cleNonEnvoye()){try{localStorage.removeItem(c.cle);}catch(e){}}
      return false;
    }
    // Envoi en cours dans un AUTRE onglet ouvert : pas une saisie perdue.
    if(c.cle!==cleNonEnvoye()&&c.raison==='envoi'&&maintenant-Date.parse(c.maj)<30000)return false;
    return true;
  });
  // Retire les copies traitées — sauf celle de CET onglet, réécrite juste avant si on la garde
  const consommer=()=>copies.forEach(c=>{if(c.cle!==cleNonEnvoye()){try{localStorage.removeItem(c.cle);}catch(e){}}});
  if(!copies.length){
    if(dataValide)applyMigrated(migrateState(data));
    return 'serveur';
  }
  const [recente,...autres]=copies;
  if(!dataValide){
    // Version absente du serveur : la copie locale la plus récente est la seule source.
    applyMigrated(migrateState(recente.state));
    sauvegarderCopiesSecours(autres.map(c=>c.state));
    ecrireCopieNonEnvoyee('attente');consommer();
    return 'local';
  }
  const garderLocal=confirm(
    `⚠ Des modifications faites sur cet ordinateur n'ont pas été enregistrées sur le serveur `+
    `(version « ${state.ui.userName||'Partagé'} »${copies.length>1?`, ${copies.length} copies dans des onglets différents`:""}).\n\n`+
    `• Cet ordinateur : ${recente.state.items.length} opération(s), modifié le ${fmtDateHeure(recente.maj)}\n`+
    `• Serveur : ${data.items.length} opération(s), enregistré le ${majServeur?fmtDateHeure(majServeur):(data.lastModified||'?')}\n\n`+
    `OK : garder la version de CET ORDINATEUR et l'envoyer au serveur (la version serveur actuelle est conservée sans limite de durée dans l'historique du serveur).\n`+
    `Annuler : reprendre la version du SERVEUR (celle de cet ordinateur est téléchargée en fichier de secours, réimportable avec 📂 Charger).`);
  if(garderLocal){
    applyMigrated(migrateState(recente.state));
    sauvegarderCopiesSecours(autres.map(c=>c.state));
    remplacementChoisi=true;
    ecrireCopieNonEnvoyee('attente');consommer();
    return 'local';
  }
  sauvegarderCopiesSecours(copies.map(c=>c.state));
  consommer();
  remplacementChoisi=false;
  try{localStorage.removeItem(cleNonEnvoye());}catch(e){}
  applyMigrated(migrateState(data));
  return 'serveur';
}

// Nom de version qui ne diffère d'une version serveur que par la casse/les accents
// (créé avec l'ancien code) : on bascule sur le nom exact du serveur en emportant
// le cache et les copies non envoyées de ce navigateur.
function renommerVersionLocale(ancien,nouveau){
  try{
    const cacheAncien=localStorage.getItem("contrat_rural_state:"+ancien);
    if(cacheAncien!==null&&localStorage.getItem("contrat_rural_state:"+nouveau)===null)localStorage.setItem("contrat_rural_state:"+nouveau,cacheAncien);
    lireCopiesNonEnvoyees(ancien).forEach(c=>{
      localStorage.setItem(prefixeNonEnvoye(nouveau)+c.cle.slice(prefixeNonEnvoye(ancien).length),localStorage.getItem(c.cle));
      localStorage.removeItem(c.cle);
    });
    localStorage.setItem("contrat_rural_user",nouveau);
  }catch(e){console.error("Renommage local impossible:",e);}
  state.ui.userName=nouveau;
  if(typeof updateUserSelectorLabel==='function')updateUserSelectorLabel();
}
async function chargerVersionActive(){
  let server=await loadFromServer();
  if(server&&!server.ok&&server.collision&&server.existant){
    renommerVersionLocale(state.ui.userName||'',server.existant);
    server=await loadFromServer();
  }
  return server;
}

/* ---- Bandeau d'état de la sauvegarde ---- */
function afficherBandeauSynchro(raison){
  const el=document.getElementById("sync-banner");
  if(!el)return;
  if(!raison){el.hidden=true;el.innerHTML='';return;}
  const portail=`<a href="/apps/index.html" target="_blank" rel="noopener">ouvrir le portail dans un nouvel onglet</a>`;
  const msgs={
    session:`<strong>Session expirée :</strong> vos dernières modifications sont gardées sur cet ordinateur mais <strong>pas sur le serveur</strong>. Reconnectez-vous (${portail}) puis revenez ici : l'envoi reprendra tout seul. Ne fermez pas cet onglet.`,
    serveur:`<strong>Serveur en erreur :</strong> modifications gardées sur cet ordinateur, nouvel essai automatique. <button type="button" onclick="reprendreSynchro()">Réessayer maintenant</button>`,
    reseau:`<strong>Serveur injoignable :</strong> modifications gardées sur cet ordinateur, nouvel essai automatique. <button type="button" onclick="reprendreSynchro()">Réessayer maintenant</button>`,
    conflit:`<strong>Conflit :</strong> cette version a été modifiée ailleurs. Vos modifications sont gardées sur cet ordinateur. <button type="button" onclick="location.reload()">Recharger et choisir la version à garder</button>`,
    chargement:`<strong>Chargement impossible :</strong> la copie de cet ordinateur est affichée. Vos modifications y sont gardées et seront envoyées dès que le serveur répondra. <button type="button" onclick="reprendreSynchro()">Réessayer</button>`,
    usine:`<strong>Serveur injoignable :</strong> des <strong>données d'exemple</strong> sont affichées et rien n'est enregistré. <button type="button" onclick="reprendreSynchro()">Réessayer</button>`,
    quota:`<strong>Stockage du navigateur plein :</strong> vos dernières modifications ne peuvent pas être gardées sur cet ordinateur. Cliquez sur <strong>💾 Exporter</strong> avant de fermer cet onglet.`
  };
  el.innerHTML=msgs[raison]||msgs.serveur;
  el.className='sync-banner '+(raison==='usine'||raison==='conflit'||raison==='session'||raison==='quota'?'grave':'');
  el.hidden=false;
}

// Reprise : rechargement si le premier chargement a échoué, sinon renvoi de l'état.
// Une seule reprise à la fois, et jamais pendant un chargement (démarrage ou
// changement de version) : deux reprises simultanées affichaient deux dialogues.
var chargementEnCours=true;   // levé à la fin de loadState
let repriseEnCours=null;
function reprendreSynchro(){
  if(chargementEnCours||conflitServeur)return Promise.resolve();
  if(repriseEnCours)return repriseEnCours;
  repriseEnCours=(async()=>{
    if(serverRev===null){
      const server=await chargerVersionActive();
      if(!server||!server.ok){afficherBandeauSynchro(modeSecours==='usine'?'usine':'chargement');return;}
      if(!tauxFctvaLu)await chargerTauxFctva();
      const etaitUsine=modeSecours==='usine';
      modeSecours=null;
      if(etaitUsine){
        if(server.data&&server.data.items&&server.data.parametres)applyMigrated(migrateState(server.data));
        saveLocal();marquerSynchro();renderAll();
        return;
      }
      const choix=integrerVersionServeur(server.data,server.majServeur);
      renderAll();saveLocal();
      if(choix==='local'){nonSynchro=true;await saveToServer();}
      else marquerSynchro();
      return;
    }
    if(!nonSynchro)return;
    await rafraichirSession();
    await saveToServer();
  })().finally(()=>{repriseEnCours=null;});
  return repriseEnCours;
}
// Nouvel essai automatique : retour sur l'onglet, retour du réseau, toutes les minutes.
if(!window.location.hash.includes('test')){
  window.addEventListener('focus',()=>{if(nonSynchro||serverRev===null)reprendreSynchro();});
  window.addEventListener('online',()=>{if(nonSynchro||serverRev===null)reprendreSynchro();});
  setInterval(()=>{if(nonSynchro||(serverRev===null&&modeSecours))reprendreSynchro();},60000);
  window.addEventListener('beforeunload',e=>{
    if(nonSynchro||sauvegardesEnCours>0){e.preventDefault();e.returnValue='';}
  });
}

function migrateItems(items){
  return (items||[]).map(it=>{
    let newIt={...it};
    // Ancien format repartition → annee_depense
    if(!newIt.annee_depense && newIt.repartition){
      let mx=2027,mv=-1;
      for(const[a,v] of Object.entries(newIt.repartition)){const n=parseInt(a);if(v>mv){mv=v;mx=n;}}
      delete newIt.repartition;
      newIt.annee_depense=mx;
    }
    // Ancien format cor:bool → contrat_id
    if('cor' in newIt){
      newIt.contrat_id=newIt.cor?"cor1":null;
      delete newIt.cor;
    }
    if(!('contrat_id' in newIt))newIt.contrat_id=null;
    return newIt;
  });
}

function migrateState(loaded){
  // 1. Créer state.contrats si absent
  if(!loaded.contrats){
    loaded.contrats=[{
      id:"cor1",nom:"CoR 1",couleur:"#2e7d32",annee_debut:2026,annee_fin:2031,
      plafond:loaded.parametres?.plafond_cor||500000,
      taux:loaded.parametres?.taux_cor||0.70
    }];
  }
  // 2. Nettoyer anciens params globaux CoR
  if(loaded.parametres){
    delete loaded.parametres.plafond_cor;
    delete loaded.parametres.taux_cor;
  }
  // 2.5 Engagements par contrat : hériter de l'ancien format global (parametres.engagements)
  loaded.contrats.forEach(c=>{
    if(!c.engagements)c.engagements={...(loaded.parametres?.engagements||{})};
  });
  // 3. Migrer items (ancien format + enrichissement v3)
  // Copie profonde : un spread simple partageait les tableaux photos/devis de
  // DEFAULT_ITEM_FIELDS entre items (une pièce poussée sur un item apparaissait sur tous).
  loaded.items=migrateItems(loaded.items).map(it=>({...JSON.parse(JSON.stringify(DEFAULT_ITEM_FIELDS)),...it}));
  // 3.5 Split pieces_jointes into photos and devis (backward compatibility)
  loaded.items.forEach(it => {
    if (it.pieces_jointes?.length > 0) {
      it.photos = it.photos || [];
      it.devis = it.devis || [];
      it.pieces_jointes.forEach(file => {
        if (/\.pdf$/i.test(file)) {
          if (!it.devis.includes(file)) it.devis.push(file);
        } else {
          if (!it.photos.includes(file)) it.photos.push(file);
        }
      });
      it.pieces_jointes = [];
    }
  });
  // 4. Étendre à 2033
  if(!loaded.parametres)loaded.parametres={};
  if(!loaded.parametres.dette_existante)loaded.parametres.dette_existante={};
  if(!loaded.parametres.engagements)loaded.parametres.engagements={};
  if(!('taux_tva_defaut' in loaded.parametres))loaded.parametres.taux_tva_defaut=0.10;
  if(!loaded.virement_fonctionnement)loaded.virement_fonctionnement={};
  ANNEES.forEach(a=>{
    if(!(a in loaded.parametres.dette_existante))loaded.parametres.dette_existante[a]=0;
    if(!(a in loaded.virement_fonctionnement))loaded.virement_fonctionnement[a]=0;
  });
  // 5. Migration v3 : commune
  if(!loaded.commune)loaded.commune=JSON.parse(JSON.stringify(DEFAULT_COMMUNE));
  else{
    loaded.commune={...JSON.parse(JSON.stringify(DEFAULT_COMMUNE)),...loaded.commune};
    if(!loaded.commune.maire)loaded.commune.maire={...DEFAULT_COMMUNE.maire};
    else loaded.commune.maire={...DEFAULT_COMMUNE.maire,...loaded.commune.maire};
    if(!loaded.commune.adresse_mairie)loaded.commune.adresse_mairie={...DEFAULT_COMMUNE.adresse_mairie};
    else loaded.commune.adresse_mairie={...DEFAULT_COMMUNE.adresse_mairie,...loaded.commune.adresse_mairie};
    if(!loaded.commune.documents_urbanisme)loaded.commune.documents_urbanisme={...DEFAULT_COMMUNE.documents_urbanisme};
    else loaded.commune.documents_urbanisme={...DEFAULT_COMMUNE.documents_urbanisme,...loaded.commune.documents_urbanisme};
  }
  // 6. Migration rétro-compatibilité : données anciennes commune → contrats
  if(loaded.commune?.enjeux_strategiques || loaded.commune?.date_deliberation_cor){
    loaded.contrats.forEach(c=>{
      if(!c.enjeux_strategiques && loaded.commune?.enjeux_strategiques)c.enjeux_strategiques=loaded.commune.enjeux_strategiques;
      if(!c.date_deliberation_cor && loaded.commune?.date_deliberation_cor)c.date_deliberation_cor=loaded.commune.date_deliberation_cor;
      if(!c.numero_deliberation_cor && loaded.commune?.numero_deliberation_cor)c.numero_deliberation_cor=loaded.commune.numero_deliberation_cor;
    });
  }
  // 7. Identifiants et couleurs : insérés tels quels dans des attributs onclick/style.
  //    Sûrs quand ils viennent de l'interface (uid(), <input type=color>), pas d'un JSON
  //    importé ou écrit via l'API → format imposé, sinon régénéré.
  const idOk=v=>typeof v==='string'&&/^[A-Za-z0-9_-]{1,40}$/.test(v);
  const couleurOk=v=>typeof v==='string'&&/^#[0-9a-fA-F]{3,8}$/.test(v);
  const remapContrat={};
  loaded.contrats.forEach(c=>{
    if(!idOk(c.id)){const n='c'+uid().slice(1);remapContrat[c.id]=n;c.id=n;}
    if(!couleurOk(c.couleur))c.couleur="#2e7d32";
  });
  loaded.items.forEach(it=>{
    if(!idOk(it.id))it.id=uid();
    if(it.contrat_id!=null&&remapContrat[it.contrat_id]!==undefined)it.contrat_id=remapContrat[it.contrat_id];
  });
  (loaded.emprunts||[]).forEach(e=>{if(!idOk(e.id))e.id='e'+uid().slice(1);});
  if(loaded.ui&&remapContrat[loaded.ui.dossierContratId]!==undefined)loaded.ui.dossierContratId=remapContrat[loaded.ui.dossierContratId];
  // 8. Catégories
  if(!loaded.categories||!loaded.categories.length){
    const fromItems=[...new Set((loaded.items||[]).map(i=>i.categorie).filter(Boolean))];
    loaded.categories=[...new Set([...INIT_CATEGORIES,...fromItems])];
  }
  return loaded;
}

function applyMigrated(migrated){
  state.commune=migrated.commune||state.commune;
  state.contrats=migrated.contrats;
  state.parametres={...state.parametres,...migrated.parametres};
  state.items=migrated.items;
  if(migrated.categories?.length)state.categories=migrated.categories;
  state.emprunts=migrated.emprunts||[];
  state.virement_fonctionnement=migrated.virement_fonctionnement||state.virement_fonctionnement;
  state.journalEnvois=Array.isArray(migrated.journalEnvois)?migrated.journalEnvois.slice(-JOURNAL_MAX):[];
  if(migrated.ui){
    // userName est une identité client (localStorage), JAMAIS chargée depuis le fichier serveur
    const {userName:_ignore, ...uiSansUser}=migrated.ui;
    state.ui={...state.ui,...uiSansUser};
  }
}

async function loadState(){
  chargementEnCours=true;
  try{
    // 0. Restaurer le userName depuis localStorage AVANT de contacter le serveur
    //    (sinon loadFromServer interroge ?user= et récupère le state partagé par défaut)
    try{
      const savedUser=localStorage.getItem("contrat_rural_user");
      if(savedUser!==null)state.ui.userName=savedUser;
    }catch(e){}
    modeSecours=null;
    // 1. Essayer le serveur en priorité (nom en collision → nom exact du serveur)
    const server=await chargerVersionActive();
    if(server && server.ok){
      const existe=!!(server.data&&server.data.items&&server.data.parametres);
      // Modifications jamais confirmées par le serveur ? → choix explicite, rien n'est écrasé en silence.
      const choix=integrerVersionServeur(server.data,server.majServeur);
      if(!existe&&choix!=='local'){
        // Version pas encore créée sur le serveur : on repart du cache de cette version
        const saved=localStorage.getItem(stateStorageKey());
        if(saved){try{applyMigrated(migrateState(JSON.parse(saved)));}catch(err){console.warn("Erreur chargement local:",err);}}
      }
      try{
        saveLocal();
        // Purge de l'ancienne clé globale : partagée entre élus, elle pouvait
        // faire charger les données d'un autre utilisateur. Jamais relue.
        localStorage.removeItem("contrat_rural_state");
      }catch(e){}
      if(choix==='local'){nonSynchro=true;saveToServer();}
      else marquerSynchro();
      return;
    }
    // 2. Serveur injoignable : serverRev reste null → aucune écriture serveur
    //    tant qu'un chargement n'a pas réussi (voir reprendreSynchro).
    //    Une copie non envoyée de ce navigateur prime sur le simple cache.
    const copies=lireCopiesNonEnvoyees();
    const saved=localStorage.getItem(stateStorageKey());
    try{
      if(copies.length)applyMigrated(migrateState(copies[0].state));
      else if(saved)applyMigrated(migrateState(JSON.parse(saved)));
    }catch(err){console.warn("Erreur chargement local:",err);}
    modeSecours=(copies.length||saved)?'cache':'usine';
    afficherBandeauSynchro(modeSecours==='usine'?'usine':'chargement');
  }finally{
    chargementEnCours=false;
  }
}

/* ---- Sélecteur d'utilisateur ---- */
function sanitizeUserName(s){
  return String(s||'').trim().replace(/[^a-zA-Z0-9\-_àâéèêëîïôùûüçÀÂÉÈÊËÎÏÔÙÛÜÇ]/gu,'').slice(0,30);
}

function updateUserSelectorLabel(){
  const label=document.getElementById("user-current-label");
  const btn=document.getElementById("user-switch-btn");
  if(!label||!btn)return;
  const name=state.ui.userName||'';
  label.textContent=name||"Aucune version";
  btn.classList.toggle("empty",!name);
}

async function fetchUserList(){
  try{
    const resp=await fetch(API_URL+'?action=list',{credentials:'include'});
    if(!resp.ok)return [];
    const list=await resp.json();
    // On masque la version "Partagé" (nom vide, héritée de l'ancien fichier unique) —
    // décision à reconfirmer une fois les valeurs réelles de nom_utilisateur vérifiées
    // en base (voir plan de migration SSO).
    return (Array.isArray(list)?list:[]).filter(u=>u.user&&u.user.length>0);
  }catch(err){console.warn("Liste des versions indisponible:",err.message);return [];}
}

async function openUserPicker(initial){
  const m=document.getElementById("modal-user-picker");
  const closeBtn=document.getElementById("user-picker-close");
  // Croix visible seulement si une version est déjà active (changement, pas démarrage forcé)
  closeBtn.style.display=(state.ui.userName&&!initial)?"":"none";
  document.body.classList.toggle("app-locked",!state.ui.userName);
  m.classList.add("open");
  const listEl=document.getElementById("user-picker-list");
  listEl.innerHTML='<p style="color:#888;font-size:.85rem">Chargement…</p>';
  const users=await fetchUserList();
  if(!users.length){
    listEl.innerHTML='<p style="color:#888;font-size:.85rem;font-style:italic">Aucune version enregistrée pour le moment. Créez la première ci-dessous.</p>';
    return;
  }
  const fmt=d=>{try{return new Date(d).toLocaleString('fr-FR',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});}catch{return '';}};
  listEl.innerHTML=users.map(u=>{
    const isCurrent=u.user===state.ui.userName;
    return `<div class="user-row" onclick="selectUserFromPicker('${esc(u.user)}')">
      <div>
        <div class="name">${esc(u.label||u.user)}${isCurrent?' <span style="font-size:.7rem;color:#2e7d32;font-weight:500">(actuel)</span>':''}</div>
        <div class="meta">Dernière modif. : ${fmt(u.lastModified)}</div>
      </div>
      <div style="font-size:1.1rem;color:#2563eb">→</div>
    </div>`;
  }).join('');
}

function closeUserPicker(){
  // Ne se ferme que si on a déjà un utilisateur (sinon l'app resterait inutilisable)
  if(!state.ui.userName)return;
  document.getElementById("modal-user-picker").classList.remove("open");
  document.body.classList.remove("app-locked");
}

async function selectUserFromPicker(name){
  // Pas de reprise automatique pendant un changement de version (et inversement)
  if(repriseEnCours)await repriseEnCours;
  chargementEnCours=true;
  try{await changerDeVersion(name);}
  finally{chargementEnCours=false;}
}
async function changerDeVersion(name){
  const clean=sanitizeUserName(name);
  if(!clean){alert("Nom de version invalide.");return;}
  // Les sauvegardes encore en file partent AVANT de changer de version (sinon
  // elles enverraient l'état de la version suivante).
  await saveChain;
  if(nonSynchro && state.ui.userName!==clean){
    alert(`Les dernières modifications de la version « ${state.ui.userName||'Partagé'} » ne sont pas sur le serveur.\nElles restent sur cet ordinateur : à la prochaine ouverture de cette version, vous pourrez les récupérer.`);
  }
  // Charge le fichier de la version cible AVANT de basculer : en cas d'erreur
  // serveur on annule, sinon on risquerait d'écraser cette version avec les
  // données de la version précédemment active.
  const revAvant=serverRev;
  const server=await loadFromServer(clean);
  if(!server||!server.ok){
    serverRev=revAvant;
    if(server&&server.collision){
      alert(`Une version « ${server.existant||'?'} » existe déjà et ne diffère de « ${clean} » que par les majuscules ou les accents.\nOuvrez-la depuis la liste, ou choisissez un autre nom.`);
    }else{
      alert("Serveur injoignable — changement de version annulé pour ne pas risquer d'écraser des données. Réessayez.");
    }
    return;
  }
  state.ui.userName=clean;
  conflitServeur=false; // nouveau fichier chargé → un conflit précédent n'a plus de sens
  modeSecours=null;
  nonSynchro=false;
  try{localStorage.setItem("contrat_rural_user",clean);}catch(e){}
  // Version existante : on l'applique (sauf modifications locales non envoyées → choix).
  // Version inexistante : nouvelle version, on garde le state courant (ou sa copie locale non envoyée).
  const choix=integrerVersionServeur(server.data,server.majServeur);
  document.getElementById("modal-user-picker").classList.remove("open");
  document.body.classList.remove("app-locked");
  updateUserSelectorLabel();
  renderAll();
  afficherBandeauSynchro(null);
  // Sauvegarde immédiate (serveur + cache local de la version choisie)
  if(choix==='local')nonSynchro=true;
  saveState();
}

async function createNewUser(){
  const input=document.getElementById("new-user-input");
  const raw=input.value;
  const clean=sanitizeUserName(raw);
  if(!clean){alert("Veuillez saisir un nom de version valide (lettres, chiffres, tirets).");return;}
  // Vérifie si déjà existant — le serveur (MySQL, collation utf8mb4_unicode_ci) ne
  // distingue ni la casse ni les accents : « Budget » et « budget » seraient la même version.
  const users=await fetchUserList();
  const norm=s=>String(s||'').normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase();
  const existant=users.find(u=>norm(u.user)===norm(clean));
  if(existant&&existant.user!==clean){
    if(!confirm(`Une version « ${existant.user} » existe déjà (le serveur ne distingue pas majuscules et accents). L'ouvrir ?`))return;
    input.value='';
    await selectUserFromPicker(existant.user);
    return;
  }
  if(existant){
    if(!confirm(`La version "${clean}" existe déjà. L'ouvrir ?`))return;
  }
  input.value='';
  await selectUserFromPicker(clean);
}

async function manualSave(){
  saveLocal();
  const btn=document.getElementById("save-btn");
  const orig=btn.textContent;
  btn.textContent="💾 Sauvegarde…";btn.style.background="#1565c0";
  const ok=await saveToServer();
  btn.textContent=ok?"✓ Sauvegardé":"⚠ Pas sur le serveur";
  btn.style.background=ok?"#2e7d32":"#e65100";
  setTimeout(()=>{btn.textContent=orig;btn.style.background="";},3000);
}

/* ---- Helpers contrats ---- */
function getContrat(id){return state.contrats.find(c=>c.id===id)||null;}
function getActiveDossierContratId(){return state.ui.dossierContratId||state.contrats[0]?.id||'cor1';}
// Engagements par contrat, avec repli sur l'ancien format global (parametres.engagements)
function getEngagements(contratId){
  const c=getContrat(contratId||getActiveDossierContratId());
  return (c&&c.engagements)||state.parametres.engagements||{};
}

function itemHorsFenetre(item){
  if(!item.contrat_id)return false;
  const c=getContrat(item.contrat_id);
  if(!c)return false;
  return item.annee_depense<c.annee_debut||item.annee_depense>c.annee_fin;
}

/* ---- Calculs CoR ---- */
function calcCor(){
  const result={parContrat:{},total:{assiette:0,subvention:0,reste:0,mou:0}};
  state.contrats.forEach(c=>{
    const items=state.items.filter(i=>i.contrat_id===c.id&&i.actif!==false);
    const assiette=items.reduce((s,i)=>s+i.cout_ht,0);
    const assietteEff=Math.min(assiette,c.plafond);
    const subvention=Math.round(assietteEff*c.taux);
    const reste=assiette-subvention;
    const mou=c.plafond-assiette;
    result.parContrat[c.id]={assiette,assietteEff,subvention,reste,mou,nbItems:items.length};
    result.total.assiette+=assiette;
    result.total.subvention+=subvention;
    result.total.reste+=reste;
  });
  result.total.mou=state.contrats.reduce((s,c)=>s+(c.plafond-result.parContrat[c.id].assiette),0);
  return result;
}

function subvItem(item){
  if(!item.contrat_id||item.actif===false)return 0;
  const c=getContrat(item.contrat_id);
  if(!c)return 0;
  const items=state.items.filter(i=>i.contrat_id===c.id&&i.actif!==false);
  const assiette=items.reduce((s,i)=>s+i.cout_ht,0);
  const teff=assiette>c.plafond?c.plafond/assiette:1;
  return item.cout_ht*teff*c.taux;
}

// Versements de la subvention d'un item : acompte (si %) + solde, avec leur année d'encaissement.
// Utilisé par calcPlan() ; calcCompo() compte la subvention entière (subvItem), et
// Σ subvVersements = subvItem dès que l'année du solde est dans le plan.
// Renvoie [{annee, montant}] ; seules les années dans ANNEES sont retenues.
function subvVersements(item){
  if(!item.contrat_id||item.actif===false)return [];
  const sv=subvItem(item);if(sv<=0)return [];
  const out=[];
  const acompte=sv*(item.acompte_pct||0)/100;
  let solde=sv-acompte;
  if(acompte>0){
    const aa=parseInt(item.annee_acompte);
    // Acompte sans année valide (import, anciennes données) : versé avec le solde
    // plutôt que de disparaître du plan.
    if(ANNEES.includes(aa))out.push({annee:aa,montant:acompte});
    else solde+=acompte;
  }
  let as=parseInt(item.annee_subvention_cor);
  // Anciennes données sans annee_subvention_cor : défaut N+1 (plafonné à la dernière année)
  if(!ANNEES.includes(as)&&ANNEES.includes(item.annee_depense))as=Math.min(item.annee_depense+1,ANNEES[ANNEES.length-1]);
  if(ANNEES.includes(as))out.push({annee:as,montant:solde});
  return out;
}

function itemTva(item){return item.taux_tva??state.parametres.taux_tva_defaut??0.10;}
function fctvaItem(item){
  if(!item.fctva||item.cout_ht<=0||item.actif===false)return 0;
  // Assiette FCTVA = dépense TTC (taux forfaitaire appliqué au TTC, commun à toutes les versions)
  return item.cout_ht*(1+itemTva(item))*tauxFctva();
}

/* ---- Emprunts ---- */
function annuiteConst(m,r,n){return r===0?m/n:m*r/(1-Math.pow(1+r,-n));}
// Période p du prêt (p=0..k-1 : différé intérêts seuls ; p=k..k+n-1 : annuité j=p-k).
// Une période démarre au mois de souscription et chevauche donc deux années civiles.
function empruntPeriode(emp,p){
  const r=emp.taux/100,n=emp.duree_ans,k=emp.differe_ans||0;
  if(p<0||p>=k+n)return{int:0,amort:0};
  if(p<k)return{int:emp.montant*r,amort:0};
  const j=p-k;
  if(emp.type==="annuites_constantes"){
    const ac=annuiteConst(emp.montant,r,n);
    let cap=emp.montant;
    for(let x=0;x<j;x++)cap-=ac-cap*r;
    const int=cap*r;
    return{int,amort:Math.min(ac-int,cap)};
  }
  const amort=emp.montant/n;
  return{int:(emp.montant-j*amort)*r,amort};
}
function annuiteAn(emp,an){
  const m=emp.mois_souscription||1,fs=(13-m)/12,fe=(m-1)/12;
  const p=an-emp.annee_souscription;
  const a=empruntPeriode(emp,p),b=empruntPeriode(emp,p-1);
  return (a.int+a.amort)*fs+(b.int+b.amort)*fe;
}
function echeancier(emp){
  const d=emp.annee_souscription,n=emp.duree_ans,k=emp.differe_ans||0;
  const m=emp.mois_souscription||1,fs=(13-m)/12,fe=(m-1)/12;
  const lastAn=d+k+n-(fe>0?0:1); // souscription en cours d'année → une année civile de plus
  const rows=[];let cap=emp.montant;
  for(let an=d;an<=lastAn;an++){
    const p=an-d;
    const a=empruntPeriode(emp,p),b=empruntPeriode(emp,p-1);
    const int=a.int*fs+b.int*fe;
    const amort=a.amort*fs+b.amort*fe;
    const capFin=Math.max(0,cap-amort);
    rows.push({an,cap,int,amort,ann:int+amort,capFin});
    cap=capFin;
  }
  return rows;
}

/* ---- Plan de financement ---- */
function calcPlan(){
  const p=state.parametres;
  const pl={};
  ANNEES.forEach(a=>{
    pl[a]={travaux:0,travaux_ht:0,tcat:{},remb:0,remp:{},dette:p.dette_existante[a]||0,subv:0,subv_par_contrat:{},fctva:0,emp_new:0,vir:state.virement_fonctionnement[a]||0};
    state.contrats.forEach(c=>pl[a].subv_par_contrat[c.id]=0);
  });
  for(const item of state.items){
    if(item.actif===false)continue;
    const a=item.annee_depense;
    if(ANNEES.includes(a)&&item.cout_ht>0){const ttc=item.cout_ht*(1+itemTva(item));pl[a].travaux+=ttc;pl[a].travaux_ht+=item.cout_ht;pl[a].tcat[item.categorie]=(pl[a].tcat[item.categorie]||0)+ttc;}
  }
  for(const item of state.items){
    for(const v of subvVersements(item)){
      pl[v.annee].subv+=v.montant;
      pl[v.annee].subv_par_contrat[item.contrat_id]=(pl[v.annee].subv_par_contrat[item.contrat_id]||0)+v.montant;
    }
  }
  for(const item of state.items){
    if(!item.fctva||item.cout_ht<=0||item.actif===false)continue;
    const af=item.annee_depense+1;
    if(ANNEES.includes(af))pl[af].fctva+=fctvaItem(item);
  }
  for(const emp of state.emprunts){
    const a=emp.annee_souscription;
    if(ANNEES.includes(a))pl[a].emp_new+=emp.montant;
    for(const an of ANNEES){const ann=annuiteAn(emp,an);if(ann>0){pl[an].remb+=ann;pl[an].remp[emp.nom]=(pl[an].remp[emp.nom]||0)+ann;}}
  }
  let cum=p.tresorerie_initiale;
  for(const a of ANNEES){
    const d=pl[a];
    d.dep=d.travaux+d.remb+d.dette;
    d.rec=d.subv+d.fctva+d.emp_new+d.vir;
    d.sol=d.rec-d.dep;
    cum+=d.sol;d.cum=cum;
  }
  return pl;
}

/* ---- Financement des travaux : qui paie quoi (camembert filtrable) ---- */
// Lecture volontairement centrée sur les ITEMS : le camembert répond à
// « pour les travaux retenus, quelle part est subventionnée et quelle part
// reste à la charge de la commune ». Base = coût TTC (ce qui sort du budget).
//
//     Σ subventions + FCTVA + reste à charge = coût TTC des travaux retenus
//
// Volontairement absents : les emprunts (ils étalent la charge dans le temps,
// ils ne la réduisent pas — les compter ferait disparaître du reste à charge
// une somme que la commune rembourse quand même) et le virement de
// fonctionnement (ressource globale, non rattachable à des travaux).
// Ces deux postes restent traités par l'onglet Plan de financement.
const COMPO_COULEUR_FCTVA="#0288d1";
const COMPO_COULEUR_RESTE="#546e7a";
const COMPO_HORS_CONTRAT="hors";   // clé de périmètre des items sans contrat

// opts = {anneeDebut, anneeFin, categorie, perimetre:{cor1:true, hors:false}, fctva:true}
// perimetre : filtre les ITEMS par contrat ('hors' = items sans contrat).
//             Une clé absente vaut « incluse ».
// fctva:false → le FCTVA n'est pas déduit, il retombe dans le reste à charge
//             (lecture « effort de trésorerie avant remboursement N+1 »).
// La période porte sur l'ANNÉE DE DÉPENSE des items : la subvention et le FCTVA
// d'un item retenu comptent en entier, quelle que soit leur année d'encaissement.
function calcCompo(opts){
  const o=opts||{};
  let a1=Number.isInteger(o.anneeDebut)?o.anneeDebut:ANNEES[0];
  let a2=Number.isInteger(o.anneeFin)?o.anneeFin:ANNEES[ANNEES.length-1];
  if(a1>a2){const t=a1;a1=a2;a2=t;}
  const cat=o.categorie||"";
  const perim=o.perimetre||{};
  const avecFctva=o.fctva!==false;

  const items=state.items.filter(i=>
    i.actif!==false &&
    ANNEES.includes(i.annee_depense) && i.annee_depense>=a1 && i.annee_depense<=a2 &&
    (!cat||i.categorie===cat) &&
    perim[i.contrat_id||COMPO_HORS_CONTRAT]!==false
  );

  let coutHT=0,coutTTC=0,fctva=0;
  for(const i of items){
    if(i.cout_ht>0){coutHT+=i.cout_ht;coutTTC+=i.cout_ht*(1+itemTva(i));}
    fctva+=fctvaItem(i);
  }

  const parts=[];
  for(const c of state.contrats){
    let v=0;
    for(const i of items)if(i.contrat_id===c.id)v+=subvItem(i);
    parts.push({key:"subv:"+c.id,label:"Subv. "+c.nom,color:c.couleur,value:v});
  }
  const subventions=parts.reduce((s,p)=>s+p.value,0);
  if(avecFctva)parts.push({key:"fctva",label:"FCTVA",color:COMPO_COULEUR_FCTVA,value:fctva});

  // Reste à charge = ce que la commune paie réellement sur ces travaux
  const reste=coutTTC-subventions-(avecFctva?fctva:0);
  parts.push({key:"reste",label:"Reste à charge commune",color:COMPO_COULEUR_RESTE,value:Math.max(0,reste)});

  return {parts,coutHT,coutTTC,subventions,fctva,avecFctva,reste,
          excedent:Math.max(0,-reste),nbItems:items.length,
          anneeDebut:a1,anneeFin:a2,categorie:cat};
}

/* ---- fillYearSelects ---- */
function fillYearSelects(){
  document.querySelectorAll('select[data-years]').forEach(sel=>{
    const current=sel.value;
    sel.innerHTML=ANNEES.map(a=>`<option value="${a}">${a}</option>`).join('');
    if(current)sel.value=current;
  });
}

/* ---- Render KPIs ---- */
function renderKPIs(){
  const cor=calcCor();
  const pl=calcPlan();
  const totalFctva=Math.round(state.items.reduce((s,i)=>s+fctvaItem(i),0));
  // Part du FCTVA versée après la dernière année du plan (ex. dépense 2033 → FCTVA 2034)
  const fctvaHorsPlan=totalFctva-Math.round(ANNEES.reduce((s,a)=>s+pl[a].fctva,0));
  const n=state.contrats.length;
  let html=`<div class="kpi-contrats-row n${n}">`;
  state.contrats.forEach(c=>{
    const pc=cor.parContrat[c.id]||{assiette:0,subvention:0,mou:0};
    const fillPct=c.plafond>0?pc.assiette/c.plafond*100:0;
    const jaugeColor=fillPct>100?"#dc2626":fillPct>90?"#f59e0b":c.couleur;
    const mouColor=pc.mou<0?"#dc2626":pc.mou<50000?"#e65100":"#2e7d32";
    html+=`<div class="kpi-contrat" style="border-left:4px solid ${c.couleur}">
      <div class="kpi-contrat-header">
        <span class="kpi-contrat-nom" style="color:${c.couleur}">◉ ${esc(c.nom)}</span>
        <span class="kpi-contrat-periode">${c.annee_debut}–${c.annee_fin}</span>
      </div>
      <div class="kpi-contrat-jauge">
        <div class="jauge-fill" style="width:${Math.min(fillPct,100).toFixed(1)}%;background:${jaugeColor}"></div>
        <span class="jauge-label">${fillPct.toFixed(0)}%</span>
      </div>
      <div class="kpi-contrat-stats">
        Assiette : <b>${fmt(Math.round(pc.assiette))}</b> / ${fmt(c.plafond)}<br>
        Subvention : <b>${fmt(pc.subvention)}</b> · ${pc.mou<0?"⚠ Dépassement":"Mou"} : <b style="color:${mouColor}">${fmt(Math.abs(Math.round(pc.mou)))}</b>
      </div>
    </div>`;
  });
  html+=`</div>`;
  const mc=cor.total.mou<0?"red":cor.total.mou<50000?"orange":"blue";
  html+=`<div class="kpi-compact-row">
    <div class="kpi-card blue"><div class="kpi-label">Total assiette CoR</div><div class="kpi-value">${fmt(Math.round(cor.total.assiette))}</div><div class="kpi-sub">tous contrats</div></div>
    <div class="kpi-card green"><div class="kpi-label">Total subventions</div><div class="kpi-value">${fmt(cor.total.subvention)}</div><div class="kpi-sub">Région 40% + Dépt 30%</div></div>
    <div class="kpi-card orange"><div class="kpi-label">Reste à charge</div><div class="kpi-value">${fmt(Math.round(cor.total.reste))}</div><div class="kpi-sub">items CoR, HT</div></div>
    <div class="kpi-card blue"><div class="kpi-label">FCTVA total (N+1)</div><div class="kpi-value">${fmt(totalFctva)}</div><div class="kpi-sub">${fctvaHorsPlan>0?`⚠ dont ${fmt(fctvaHorsPlan)} au-delà de ${ANNEES[ANNEES.length-1]} (hors plan)`:`${tauxFctvaPct().toLocaleString("fr-FR",{maximumFractionDigits:6})} % de la dépense TTC`}</div></div>
  </div>`;
  document.getElementById("kpi-bar").innerHTML=html;
}

/* ---- Render Items ---- */
function renderItemsTab(){
  const fc=document.getElementById("filter-cat").value;
  const fs=document.getElementById("filter-statut").value;
  const fcont=document.getElementById("filter-contrat");
  const prevCont=fcont.value;
  fcont.innerHTML='<option value="">Contrat : Tous</option>'+
    state.contrats.map(c=>`<option value="${esc(c.id)}">${esc(c.nom)}</option>`).join("")+
    '<option value="none">⚪ Hors CoR</option>';
  if(prevCont)fcont.value=prevCont;
  const fcontVal=fcont.value;

  const cats=state.categories;
  const sel=document.getElementById("filter-cat");
  const prev=sel.value;
  sel.innerHTML='<option value="">Toutes</option>'+cats.map(c=>`<option value="${esc(c)}"${c===prev?" selected":""}>${esc(c)}</option>`).join("");

  let items=state.items;
  if(fc)items=items.filter(i=>i.categorie===fc);
  if(fs)items=items.filter(i=>i.statut===fs);
  if(fcontVal==="none")items=items.filter(i=>!i.contrat_id);
  else if(fcontVal)items=items.filter(i=>i.contrat_id===fcontVal);
  const hideInactifs=document.getElementById("filter-hide-inactifs")?.checked;
  if(hideInactifs)items=items.filter(i=>i.actif!==false);

  const statutOrd={'à valider':0,'en cours':1,'validé':2,'réalisé':3};
  const sortKey=(it)=>{switch(itemSort.col){
    case'cat':return it.categorie;case'item':return it.item;
    case'cout':return it.cout_ht;case'tva':return itemTva(it);case'annee_dep':return it.annee_depense||9999;
    case'cor':return it.contrat_id||'zzz';case'subv':return it.contrat_id?subvItem(it):0;
    case'annee_subv':return parseInt(it.annee_subvention_cor)||9999;
    case'fctva':return fctvaItem(it);
    case'statut':return statutOrd[it.statut]??0;
    default:return 0;}};
  if(itemSort.col)items=[...items].sort((a,b)=>{const va=sortKey(a),vb=sortKey(b);return va<vb?-itemSort.dir:va>vb?itemSort.dir:0;});

  const th=(label,col,cls)=>{const sorted=itemSort.col===col;const icon=sorted?(itemSort.dir===1?'↑':'↓'):'↕';return`<th class="${cls||''}${col?' sortable-th'+(sorted?' sorted':''):''}" ${col?`onclick="sortCol('${col}')"`:''}>${label}${col?`<span class="sort-icon">${icon}</span>`:''}</th>`;};
  document.getElementById("items-thead-tr").innerHTML=th('Catégorie','cat')+th('Item','item')+th('Coût HT','cout','amount')+th('TVA %','tva')+th('Année','annee_dep')+th('Contrat','cor')+th('Subv. CoR','subv','amount')+th('Année subv.','annee_subv')+th('FCTVA','fctva','amount')+th('Statut','statut')+th('Dossier',null)+th('Actions',null);

  const statLabel=s=>s==="à valider"?"⏳ à valider":s==="validé"?"✓ validé":s==="en cours"?"▶ en cours":"✅ réalisé";
  const statCls=s=>s==="validé"?"statut-valide":s==="en cours"?"statut-cours":s==="réalisé"?"statut-realise":"statut-avalidier";

  const badgeCont=item=>{
    if(!item.contrat_id)return`<span class="contrat-badge none">—</span>`;
    const c=getContrat(item.contrat_id);
    if(!c)return`<span class="contrat-badge none">?</span>`;
    const warn=itemHorsFenetre(item)?` <span title="Année hors fenêtre du ${esc(c.nom)} (${c.annee_debut}–${c.annee_fin})">⚠️</span>`:'';
    return`<span class="contrat-badge" style="background:${c.couleur}22;color:${c.couleur}">${esc(c.nom)}</span>${warn}`;
  };

  const dossierBadge=it=>{const c=calcItemCompletude(it);return c.niveau==="complet"?`<span title="Dossier complet (${c.pct}%)">🟢</span>`:c.niveau==="partiel"?`<span title="Dossier partiel (${c.pct}%)">🟡</span>`:`<span title="Dossier insuffisant (${c.pct}%)">🔴</span>`;};
  document.getElementById("items-tbody").innerHTML=
    items.map(it=>{
      const inactif=it.actif===false;
      const badgeInactif=inactif?'<span class="badge-inactif">🚫 Désactivé</span>':'';
      const toggleLabel=inactif?'Réactiver':'Désactiver';
      const toggleIcon=inactif?'👁':'🚫';
      return`<tr class="${inactif?'item-inactif':''}">
      <td>${esc(it.categorie)}</td>
      <td title="${esc(it.notes)}">${esc(it.item)}${it.notes?" 📝":""}${badgeInactif}</td>
      <td class="amount" style="${!inactif&&!it.devis?.length?'color:#c62828;font-weight:600':''}" title="${!it.devis?.length?'Aucun devis associé — montant non justifié':''}">${fmt(it.cout_ht)}${!inactif&&!it.devis?.length?' ⚠':''}</td>
      <td style="text-align:center;font-size:0.82rem">${(itemTva(it)*100).toFixed(0)}%</td>
      <td style="text-align:center">${it.annee_depense||"—"}</td>
      <td>${badgeCont(it)}</td>
      <td class="amount">${it.contrat_id?fmt(Math.round(subvItem(it))):"—"}</td>
      <td style="text-align:center;font-size:0.78rem">${it.contrat_id?it.annee_subvention_cor:"—"}</td>
      <td class="amount">${it.fctva?fmt(Math.round(fctvaItem(it))):"—"}</td>
      <td><span class="statut-badge ${statCls(it.statut)}">${statLabel(it.statut)}</span></td>
      <td style="text-align:center;font-size:1rem">${dossierBadge(it)}</td>
      <td><div class="action-btns">
        <button class="btn btn-outline btn-sm btn-toggle-actif" onclick="toggleActif('${it.id}')" title="${toggleLabel}">${toggleIcon}</button>
        <button class="btn btn-outline btn-sm" onclick="openItemModal('${it.id}')">✏</button>
        <button class="btn btn-danger btn-sm" onclick="delItem('${it.id}')">🗑</button>
      </div></td>
    </tr>`;}).join("")
    +(()=>{
      const actifsItems=items.filter(i=>i.actif!==false);
      const nbInactifs=items.length-actifsItems.length;
      const labelInactifs=nbInactifs>0?` <span style="color:#666;font-weight:400">(+${nbInactifs} désactivé${nbInactifs>1?'s':''})</span>`:'';
      return`<tr class="total-row">
      <td colspan="2">TOTAL (${actifsItems.length} actif${actifsItems.length>1?'s':''})${labelInactifs}</td>
      <td class="amount">${fmt(actifsItems.reduce((s,i)=>s+i.cout_ht,0))}</td>
      <td style="text-align:center;font-size:0.73rem">—</td>
      <td></td>
      <td style="font-size:0.73rem">CoR: ${fmt(actifsItems.filter(i=>i.contrat_id).reduce((s,i)=>s+i.cout_ht,0))}</td>
      <td class="amount" title="Subvention totale items CoR actifs (hors filtre)">${fmt(Math.round(state.items.filter(i=>i.contrat_id&&i.actif!==false).reduce((s,i)=>s+subvItem(i),0)))}</td>
      <td></td>
      <td class="amount">${fmt(Math.round(actifsItems.reduce((s,i)=>s+fctvaItem(i),0)))}</td>
      <td colspan="2"></td>
    </tr>`;})();
}

/* ---- Render Contrats ---- */
function renderContratsTab(){
  const cor=calcCor();
  const n=ANNEES.length;
  const first=ANNEES[0];

  // Timeline
  let tlHtml=`<div class="timeline-card">
    <h3 style="font-size:0.85rem;font-weight:700;color:#1a3a5c;margin-bottom:12px">Fenêtres temporelles</h3>
    <div class="timeline-grid">
      <div style="display:grid;grid-template-columns:repeat(8,1fr);margin-bottom:4px">
        ${ANNEES.map(a=>`<div style="text-align:center;font-size:0.72rem;font-weight:600;color:${a>=2032?'#dc2626':'#555'}">${a}${a===2032||a===2033?' 🗳️':''}</div>`).join("")}
      </div>`;

  state.contrats.forEach(c=>{
    const pc=cor.parContrat[c.id]||{assiette:0};
    const fill=c.plafond>0?(pc.assiette/c.plafond*100).toFixed(0):0;
    const leftPct=(c.annee_debut-first)/n*100;
    const widthPct=(c.annee_fin-c.annee_debut+1)/n*100;
    tlHtml+=`<div class="timeline-row">
      <div class="timeline-bar" style="left:${leftPct}%;width:${widthPct}%;background:${c.couleur}"
           title="${esc(c.nom)} · ${c.annee_debut}–${c.annee_fin} · ${fill}% rempli">${esc(c.nom)}</div>
    </div>`;
  });
  tlHtml+=`</div></div>`;

  // Cartes détaillées
  let cardsHtml=state.contrats.map(c=>{
    const pc=cor.parContrat[c.id]||{assiette:0,subvention:0,mou:0,nbItems:0};
    // Taux réel (peut dépasser 100 %) pour la couleur et le libellé ; borné pour la largeur seulement
    const fillPctReel=c.plafond>0?pc.assiette/c.plafond*100:0;
    const fillPct=Math.min(fillPctReel,100);
    const jaugeColor=fillPctReel>100?"#dc2626":fillPctReel>90?"#f59e0b":c.couleur;
    const mouColor=pc.mou<0?"#dc2626":pc.mou<50000?"#e65100":"#2e7d32";
    return`<div class="contrat-card" style="border-top:4px solid ${c.couleur}">
      <div class="contrat-card-header">
        <h3 style="color:${c.couleur}">◉ ${esc(c.nom)}</h3>
        <div style="display:flex;gap:6px">
          <button class="btn btn-outline btn-sm" onclick="openContratModal('${c.id}')">✏ Modifier</button>
          ${state.contrats.length>1?`<button class="btn btn-danger btn-sm" onclick="deleteContrat('${c.id}')">🗑</button>`:""}
        </div>
      </div>
      <div style="font-size:0.82rem;color:#444;line-height:1.8">
        <div>Période : <b>${c.annee_debut}–${c.annee_fin}</b> · Plafond : <b>${fmt(c.plafond)}</b> · Taux : <b>${Math.round(c.taux*100)}%</b></div>
        <div class="kpi-contrat-jauge" style="margin:8px 0">
          <div class="jauge-fill" style="width:${fillPct.toFixed(1)}%;background:${jaugeColor}"></div>
          <span class="jauge-label">${fillPctReel.toFixed(0)}%</span>
        </div>
        <div>Items : <b>${pc.nbItems}</b> · Assiette : <b>${fmt(Math.round(pc.assiette))}</b> · Subvention : <b>${fmt(pc.subvention)}</b> · ${pc.mou<0?"⚠ Dépassement":"Mou"} : <b style="color:${mouColor}">${fmt(Math.abs(Math.round(pc.mou)))}</b></div>
      </div>
    </div>`;
  }).join("");

  const addBtn=state.contrats.length<2?`<button class="btn btn-green" onclick="addSecondContrat()" style="margin-bottom:16px">+ Ajouter un CoR 2</button>`:"";

  const helpHtml=`<div class="alert alert-info">
    <b>ℹ Rappel</b> · Plafond CoR : 500 000 € HT · Taux : 70% (Région 40% + Département 30%) · Durée : 6 ans maximum · Un nouveau CoR ne peut être signé qu'après solde substantiel du précédent.
  </div>`;

  document.getElementById("tab-contrats").innerHTML=tlHtml+addBtn+cardsHtml+helpHtml;
}

/* ---- Render Plan ---- */
function renderPlanTab(){
  const pl=calcPlan();

  const tdCls=a=>a===2032?'amount year-elec-2032':a===2033?'amount year-elec-2033':'amount';
  const hdr=ANNEES.map(a=>{
    const cls=tdCls(a);
    const icon=a===2032||a===2033?' 🗳️':'';
    const title=a===2032?' title="Présidentielles 2032"':a===2033?' title="Municipales 2033"':'';
    const actifs=state.contrats.filter(c=>a>=c.annee_debut&&a<=c.annee_fin);
    const dots=actifs.length
      ?actifs.map(c=>`<span style="width:7px;height:7px;border-radius:50%;background:${c.couleur};display:inline-block;margin:0 1px" title="${esc(c.nom)}"></span>`).join("")
      :`<span style="width:7px;height:7px;border-radius:50%;background:#e5e7eb;display:inline-block"></span>`;
    return`<th class="${cls}"${title}><div>${a}${icon}</div><div style="margin-top:3px;text-align:center">${dots}</div></th>`;
  }).join("")+`<th class="amount">TOTAL</th>`;

  const row=(label,vals,cls,pad)=>{
    const t=vals.reduce((s,v)=>s+v,0);
    return`<tr class="${cls||''}"><td${pad?` style="padding-left:${pad}px"`:""}>${label}</td>${vals.map((v,i)=>`<td class="${tdCls(ANNEES[i])}">${fmtN(Math.round(v))}</td>`).join("")}<td class="amount">${fmtN(Math.round(t))}</td></tr>`;
  };

  let h=`<thead><tr><th style="min-width:200px">Poste</th>${hdr}</tr></thead><tbody>`;
  h+=`<tr class="section-row"><td colspan="${ANNEES.length+2}">DÉPENSES</td></tr>`;
  h+=row("▶ Travaux (TTC)",ANNEES.map(a=>pl[a].travaux),"subsection-row");
  h+=row("↳ dont HT",ANNEES.map(a=>pl[a].travaux_ht),"detail-sub-row",20);
  h+=row("↳ dont TVA",ANNEES.map(a=>pl[a].travaux-pl[a].travaux_ht),"detail-sub-row",20);
  const cats=[...new Set(state.items.map(i=>i.categorie))];
  for(const c of cats){const v=ANNEES.map(a=>pl[a].tcat[c]||0);if(v.some(x=>x>0))h+=row("↳ "+esc(c)+" (TTC)",v,"detail-sub-row",20);}
  h+=row("▶ Remb. emprunts",ANNEES.map(a=>pl[a].remb),"subsection-row");
  for(const emp of state.emprunts){const v=ANNEES.map(a=>annuiteAn(emp,a));if(v.some(x=>x>0))h+=row("↳ "+esc(emp.nom),v,"detail-sub-row",20);}
  const dv=ANNEES.map(a=>pl[a].dette);if(dv.some(x=>x>0))h+=row("↳ Dette existante",dv,"detail-sub-row",20);
  h+=row("TOTAL DÉPENSES",ANNEES.map(a=>pl[a].dep),"total-row");

  h+=`<tr class="section-row"><td colspan="${ANNEES.length+2}">RECETTES</td></tr>`;

  if(state.contrats.length===1){
    const c=state.contrats[0];
    h+=row(`▶ Subvention ${esc(c.nom)}`,ANNEES.map(a=>pl[a].subv),"subsection-row");
  } else {
    const dep=state.ui.planSubvDeploye;
    const chev=dep?"▾":"▸";
    h+=`<tr class="subsection-row"><td><span style="cursor:pointer;user-select:none" onclick="togglePlanSubv()">${chev} Subventions CoR (total)</span></td>${ANNEES.map((a,i)=>`<td class="${tdCls(a)}">${fmtN(Math.round(pl[a].subv))}</td>`).join("")}<td class="amount">${fmtN(Math.round(ANNEES.reduce((s,a)=>s+pl[a].subv,0)))}</td></tr>`;
    if(dep){
      state.contrats.forEach(c=>{
        h+=row(`↳ dont ${esc(c.nom)}`,ANNEES.map(a=>pl[a].subv_par_contrat[c.id]||0),"detail-sub-row",20);
      });
    }
  }

  h+=row("FCTVA (N+1)",ANNEES.map(a=>pl[a].fctva),"subsection-row");
  h+=row("▶ Emprunts (déblocage)",ANNEES.map(a=>pl[a].emp_new),"subsection-row");
  const virCells=ANNEES.map((a,i)=>`<td class="${tdCls(a)}"><input type="number" min="0" step="1000" value="${Math.round(pl[a].vir)}" onchange="updVir(${a},this.value)" /></td>`).join("");
  h+=`<tr class="subsection-row"><td>Virement fonctionnement</td>${virCells}<td class="amount">${fmtN(Math.round(ANNEES.reduce((s,a)=>s+pl[a].vir,0)))}</td></tr>`;
  h+=row("TOTAL RECETTES",ANNEES.map(a=>pl[a].rec),"total-row");

  h+=`<tr class="section-row"><td colspan="${ANNEES.length+2}">SOLDE</td></tr>`;
  const solCells=ANNEES.map(a=>{const v=Math.round(pl[a].sol);return`<td class="${tdCls(a)} ${v>=0?'solde-pos':'solde-neg'}">${fmtN(v)}</td>`;}).join("");
  h+=`<tr style="font-weight:700"><td>Solde annuel</td>${solCells}<td></td></tr>`;
  const cumCells=ANNEES.map(a=>{const v=Math.round(pl[a].cum);return`<td class="${tdCls(a)} ${v>=0?'solde-pos':'solde-neg'}">${fmtN(v)}</td>`;}).join("");
  h+=`<tr style="font-weight:700;border-top:2px solid #1a3a5c"><td>Solde cumulé</td>${cumCells}<td></td></tr>`;
  h+=`</tbody>`;
  document.getElementById("plan-table").innerHTML=h;
}

function togglePlanSubv(){state.ui.planSubvDeploye=!state.ui.planSubvDeploye;renderPlanTab();}
function updVir(an,val){state.virement_fonctionnement[an]=parseFloat(val)||0;renderPlanTab();renderKPIs();if(document.getElementById("tab-charts").classList.contains("active"))renderChartsTab();saveState();}

/* ---- Render Emprunts ---- */
const MOIS_COURTS=["","Jan","Fév","Mar","Avr","Mai","Jun","Jul","Aoû","Sep","Oct","Nov","Déc"];
function renderEmpruntsTab(){
  const el=document.getElementById("emprunts-list");
  if(!state.emprunts.length){el.innerHTML=`<div class="alert alert-info">Aucun emprunt. Cliquez sur "+ Ajouter un emprunt".</div>`;return;}
  el.innerHTML=state.emprunts.map(emp=>{
    const r=emp.taux/100;
    const al=emp.type==="annuites_constantes"?fmt(Math.round(annuiteConst(emp.montant,r,emp.duree_ans))):"variable";
    const moisLbl=MOIS_COURTS[emp.mois_souscription||1];
    const rows=echeancier(emp);
    const amortHtml=`<div id="am-${emp.id}" style="display:none;margin:0 0 12px 16px"><div class="card" style="padding:12px"><div class="table-wrap"><table>
      <thead><tr><th>Année</th><th class="amount">Capital début</th><th class="amount">Intérêts</th><th class="amount">Amort.</th><th class="amount">Annuité</th><th class="amount">Capital fin</th></tr></thead>
      <tbody>${rows.map(r=>`<tr><td>${r.an}</td><td class="amount">${fmtN(Math.round(r.cap))}</td><td class="amount">${fmtN(Math.round(r.int))}</td><td class="amount">${fmtN(Math.round(r.amort))}</td><td class="amount">${fmtN(Math.round(r.ann))}</td><td class="amount">${fmtN(Math.round(r.capFin))}</td></tr>`).join("")}</tbody>
    </table></div></div></div>`;
    return`<div class="emprunt-row">
      <div class="emprunt-info"><div class="emprunt-name">${esc(emp.nom)}</div>
      <div class="emprunt-details">${fmt(emp.montant)} · ${emp.annee_souscription} (${moisLbl}) · ${emp.duree_ans} ans · ${emp.taux}%${emp.differe_ans?` · différé ${emp.differe_ans} an${emp.differe_ans>1?"s":""}`:""} · annuité ≈ ${al} · ${emp.type==="annuites_constantes"?"Ann. constantes":"Amort. constant"}</div></div>
      <div class="action-btns">
        <button class="btn btn-outline btn-sm" onclick="toggleAmort('${emp.id}')">📋 Échéancier</button>
        <button class="btn btn-outline btn-sm" onclick="openEmpruntModal('${emp.id}')">✏</button>
        <button class="btn btn-danger btn-sm" onclick="delEmp('${emp.id}')">🗑</button>
      </div>
    </div>${amortHtml}`;
  }).join("");
}
function toggleAmort(id){const el=document.getElementById("am-"+id);el.style.display=el.style.display==="none"?"block":"none";}

/* ---- Render Charts ---- */
function renderChartsTab(){
  const pl=calcPlan();
  const dep=ANNEES.map(a=>Math.round(pl[a].dep));
  const rec=ANNEES.map(a=>Math.round(pl[a].rec));
  const cum=ANNEES.map(a=>Math.round(pl[a].cum));

  if(charts.flux)charts.flux.destroy();
  const cvFlux=document.getElementById("chartFlux");if(!cvFlux)return;
  charts.flux=new Chart(cvFlux.getContext("2d"),{
    type:"bar",data:{labels:ANNEES.map(String),datasets:[
      {label:"Dépenses",data:dep,backgroundColor:"rgba(220,38,38,0.7)",borderRadius:3},
      {label:"Recettes",data:rec,backgroundColor:"rgba(46,125,50,0.7)",borderRadius:3}
    ]},options:{responsive:true,plugins:{legend:{position:"bottom"}},scales:{y:{ticks:{callback:v=>(v/1000).toFixed(0)+"k€"}}}}
  });

  renderCompoChart();

  if(charts.solde)charts.solde.destroy();
  const cvSolde=document.getElementById("chartSolde");if(!cvSolde)return;
  charts.solde=new Chart(cvSolde.getContext("2d"),{
    type:"bar",
    data:{
      labels:ANNEES.map(String),
      datasets:[{
        label:"Solde cumulé",
        data:cum,
        backgroundColor:cum.map((v,i)=>{
          const a=ANNEES[i];
          const pale=a===2032||a===2033;
          return v>=0?(pale?"rgba(46,125,50,0.45)":"rgba(46,125,50,0.75)"):(pale?"rgba(220,38,38,0.45)":"rgba(220,38,38,0.75)");
        }),
        borderRadius:3
      }]
    },
    options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{ticks:{callback:v=>(v/1000).toFixed(0)+"k€"},grid:{color:c=>c.tick.value===0?"#dc2626":"#e5e7eb",lineWidth:c=>c.tick.value===0?2:1}}}}
  });
}

/* ---- Camembert "Financement des travaux" : filtres + rendu ---- */
// Préférences des cases à cocher. Vit en mémoire uniquement, jamais dans state
// → aucune écriture serveur, aucun risque de conflit de révision.
// Les cases de périmètre filtrent les ITEMS ; 'fctva' bascule la lecture.
var compoPrefs={};
function toggleCompoSource(key,checked){compoPrefs[key]=checked;renderCompoChart();}

function renderCompoChart(){
  const catSel=document.getElementById("compo-cat");
  if(!catSel)return;

  // Catégories (même motif que le filtre de l'onglet Items)
  const prevCat=catSel.value;
  catSel.innerHTML='<option value="">Toutes</option>'+
    state.categories.map(c=>`<option value="${esc(c)}"${c===prevCat?" selected":""}>${esc(c)}</option>`).join("");
  const cat=catSel.value;

  // Années : options fournies par fillYearSelects() (data-years), bornes par défaut au 1er rendu
  const an1=document.getElementById("compo-an1"),an2=document.getElementById("compo-an2");
  if(!an1.options.length||!an2.options.length)fillYearSelects();
  if(!an1.dataset.init){an1.value=String(ANNEES[0]);an1.dataset.init="1";}
  if(!an2.dataset.init){an2.value=String(ANNEES[ANNEES.length-1]);an2.dataset.init="1";}
  const a1=parseInt(an1.value)||ANNEES[0];
  const a2=parseInt(an2.value)||ANNEES[ANNEES.length-1];

  // Périmètre : une case par contrat + les items sans contrat. Reconstruit à chaque
  // rendu (la liste des contrats peut changer) ; l'état dérive de compoPrefs, pas du DOM.
  const perimDefs=[
    ...state.contrats.map(c=>({key:c.id,label:c.nom})),
    {key:COMPO_HORS_CONTRAT,label:"Hors contrat"}
  ];
  const perimetre={};
  const cases=perimDefs.map(d=>{
    const checked=compoPrefs[d.key]!==false;
    perimetre[d.key]=checked;
    return `<label class="checkbox-filter"><input type="checkbox" ${checked?"checked":""}
      onchange="toggleCompoSource('${esc(d.key)}',this.checked)" /> ${esc(d.label)}</label>`;
  });
  const avecFctva=compoPrefs.fctva!==false;
  cases.push(`<label class="checkbox-filter compo-sep" title="Décoché : le FCTVA n'est pas déduit, il retombe dans le reste à charge (effort de trésorerie avant remboursement N+1)">
    <input type="checkbox" ${avecFctva?"checked":""} onchange="toggleCompoSource('fctva',this.checked)" /> Déduire le FCTVA</label>`);
  document.getElementById("compo-sources").innerHTML=
    `<span class="compo-group-label">Périmètre</span>`+cases.join("");

  const res=calcCompo({anneeDebut:a1,anneeFin:a2,categorie:cat,perimetre,fctva:avecFctva});
  const shown=res.parts.filter(p=>Math.round(p.value)>0);

  if(charts.compo)charts.compo.destroy();
  const cv=document.getElementById("chartCompo");if(!cv)return;
  charts.compo=new Chart(cv.getContext("2d"),{
    type:"doughnut",
    data:{
      labels:shown.map(p=>p.label),
      datasets:[{
        data:shown.map(p=>Math.round(p.value)),
        backgroundColor:shown.map(p=>p.color),
        borderWidth:2,borderColor:"#fff"
      }]
    },
    options:{responsive:true,plugins:{legend:{position:"right"},tooltip:{callbacks:{label:c=>{
      const pct=res.coutTTC>0?(c.raw/res.coutTTC*100):0;
      return c.label+": "+c.raw.toLocaleString("fr-FR")+" € ("+pct.toFixed(1).replace(".",",")+" %)";
    }}}}}
  });

  const notes=[];
  if(!res.nbItems)notes.push("Aucun item sur le périmètre retenu.");
  else{
    const pctReste=res.coutTTC>0?Math.max(0,res.reste)/res.coutTTC*100:0;
    notes.push(`${res.nbItems} item${res.nbItems>1?"s":""} · travaux ${a1}–${a2}${cat?` · ${esc(cat)}`:""} : `
      +`<strong>${fmt(Math.round(res.coutTTC))} TTC</strong> (${fmt(Math.round(res.coutHT))} HT)`);
    notes.push(`La commune paie <strong>${fmt(Math.round(Math.max(0,res.reste)))}</strong> (${pctReste.toFixed(0)} %).`);
  }
  if(!avecFctva&&res.fctva>0)
    notes.push(`FCTVA non déduit — ${fmt(Math.round(res.fctva))} seront remboursés l'année suivant chaque dépense.`);
  if(res.excedent>0)
    notes.push(`<span class="warn">⚠ Subventions et FCTVA dépassent le coût TTC de ${fmt(Math.round(res.excedent))} — vérifiez les taux.</span>`);
  document.getElementById("compo-note").innerHTML=notes.join("<br>");
}

/* ---- Modals ---- */
function openModal(id){document.getElementById(id).classList.add("open");}
function closeModal(id){document.getElementById(id).classList.remove("open");}

function openParamsModal(){
  const p=state.parametres;
  document.getElementById("p-taux-tva-defaut").value=(p.taux_tva_defaut??0.10)*100;
  const champFctva=document.getElementById("p-taux-fctva");
  champFctva.value=tauxFctvaPct();
  champFctva.disabled=!tauxFctvaLu;
  document.getElementById("p-taux-fctva-info").textContent=
    !tauxFctvaLu?"Taux commun illisible sur le serveur : rechargez la page pour le modifier."
    :tauxFctvaTrace?`Modifié le ${new Date(tauxFctvaTrace.le).toLocaleDateString("fr-FR")}${tauxFctvaTrace.par?" par "+tauxFctvaTrace.par:""}.`:"";
  document.getElementById("p-tresorerie").value=p.tresorerie_initiale;
  document.getElementById("p-username").value=state.ui.userName||'';
  const g=document.getElementById("dette-grid");
  g.innerHTML=ANNEES.map(a=>`<div class="year-label">${a}</div>`).join("")+ANNEES.map(a=>`<input type="number" id="d-${a}" min="0" step="1000" value="${p.dette_existante[a]||0}" />`).join("");
  openModal("modal-params");
}
// Nombre saisi, ou défaut si le champ est vide/invalide — 0 est une valeur valide.
const nombreOu=(v,defaut)=>{const n=parseFloat(v);return Number.isFinite(n)?n:defaut;};
async function saveParams(){
  // Taux FCTVA d'abord : commun à toutes les versions, il a son propre enregistrement.
  if(tauxFctvaLu){
    const pct=parseFloat(document.getElementById("p-taux-fctva").value);
    if(!(pct>=0&&pct<=100)){alert("Le taux FCTVA doit être un nombre entre 0 et 100.");return;}
    if(pct!==tauxFctvaPct()){
      const erreur=await enregistrerTauxFctva(Math.round(pct*1e6)/1e8);
      if(erreur)alert(`⚠ Le taux FCTVA n'a pas été modifié (${erreur}).\nLes autres paramètres sont enregistrés.`);
    }
  }
  const p=state.parametres;
  p.taux_tva_defaut=nombreOu(document.getElementById("p-taux-tva-defaut").value,10)/100;
  p.tresorerie_initiale=parseInt(document.getElementById("p-tresorerie").value)||0;
  ANNEES.forEach(a=>p.dette_existante[a]=parseInt(document.getElementById("d-"+a).value)||0);
  // userName n'est plus modifiable depuis Paramètres — géré par le sélecteur d'utilisateur
  closeModal("modal-params");renderAll();saveState();
}

let ficheItemSeq=0; // incrémenté à chaque ouverture de fiche (voir uploadItemFiles)
function openItemModal(id){
  ficheItemSeq++;
  const isNew=id===null;
  document.getElementById("item-modal-title").textContent=isNew?"Ajouter un item":"Modifier l'item";
  document.getElementById("edit-item-id").value=isNew?uid():id;
  const it=isNew?null:state.items.find(i=>i.id===id);

  // Champs existants
  document.getElementById("f-cat").innerHTML=state.categories.map(c=>`<option value="${esc(c)}">${esc(c)}</option>`).join("");
  document.getElementById("f-cat").value=(it&&state.categories.includes(it.categorie))?it.categorie:state.categories[0]||"";
  document.getElementById("f-item").value=it?it.item:"";
  document.getElementById("f-cout").value=it?it.cout_ht:"";
  // Vide = l'item suit le taux par défaut (Paramètres). Pré-remplir figeait le taux à l'enregistrement.
  const tvaChamp=document.getElementById("f-taux-tva");
  tvaChamp.value=it&&it.taux_tva!=null?(it.taux_tva*100).toFixed(1):"";
  tvaChamp.placeholder=`défaut : ${((state.parametres.taux_tva_defaut??0.10)*100).toFixed(1)}`;
  document.getElementById("f-statut").value=it?it.statut:"à valider";
  document.getElementById("f-fctva").checked=it?it.fctva:true;
  document.getElementById("f-actif").checked=it?(it.actif!==false):true;
  document.getElementById("f-acompte-pct").value=it?(it.acompte_pct||0):0;
  document.getElementById("f-notes").value=it?it.notes:"";

  fillYearSelects();
  document.getElementById("f-annee-dep").value=it?(it.annee_depense||2027):2027;

  // Radios contrat
  const contratId=it?(it.contrat_id||""):"";
  const cor=calcCor();
  const radiosHtml=`<label class="contrat-radio">
      <input type="radio" name="f-contrat" value="" ${!contratId?"checked":""} onchange="onContratChange()">
      <span>⚪ Aucun (hors CoR)</span>
    </label>`+
    state.contrats.map(c=>{
      const pc=cor.parContrat[c.id]||{mou:0};
      const mouLabel=pc.mou>=0?` · mou : ${fmt(Math.round(pc.mou))}`:" · ⚠️ dépassement";
      return`<label class="contrat-radio" style="border-left:3px solid ${c.couleur}">
        <input type="radio" name="f-contrat" value="${esc(c.id)}" ${contratId===c.id?"checked":""} onchange="onContratChange()">
        <span style="color:${c.couleur}">◉ ${esc(c.nom)} (${c.annee_debut}–${c.annee_fin})${mouLabel}</span>
      </label>`;
    }).join("");
  document.getElementById("contrat-radios").innerHTML=radiosHtml;

  // Année subvention override
  document.getElementById("f-subv-override").checked=false;
  document.getElementById("f-annee-subv").disabled=true;
  document.getElementById("f-annee-subv").style.opacity="0.6";
  document.getElementById("f-annee-subv").value=defaultAnneeSubv();
  if(it&&it.annee_subvention_cor&&String(it.annee_subvention_cor)!==document.getElementById("f-annee-subv").value){
    document.getElementById("f-subv-override").checked=true;
    document.getElementById("f-annee-subv").disabled=false;
    document.getElementById("f-annee-subv").style.opacity="1";
    document.getElementById("f-annee-subv").value=it.annee_subvention_cor;
  }
  document.getElementById("f-annee-acompte").value=it&&it.annee_acompte?it.annee_acompte:"2026";

  // Nouveaux champs v3
  document.getElementById("f-desc-tech").value=it?.description_technique||"";
  document.getElementById("f-objectifs").value=it?.objectifs_besoins||"";
  document.getElementById("f-insertion").value=it?.insertion_paysage_urbanisme||"";
  document.getElementById("f-niveau-etudes").value=it?.niveau_etudes||"";
  renderAttachedFiles(it?.photos||[],'f-photos-list');
  renderAttachedFiles(it?.devis||[],'f-devis-list');
  document.getElementById("f-sans-emprise").checked=!!it?.sans_emprise_physique;
  refreshItemManquesAlert(it?.photos?.length??0,it?.devis?.length??0);
  const pe=it?.performance_energetique||{};
  document.getElementById("f-pe-niveau").value=pe.niveau_vise||"";
  document.getElementById("f-pe-isolation").value=pe.isolation||"";
  document.getElementById("f-pe-chauffage").value=pe.chauffage||"";
  document.getElementById("f-pe-enr").value=pe.enr||"";
  document.getElementById("f-acces").value=it?.acces_abords||"";
  document.getElementById("f-cout-fonct").value=it?.cout_fonctionnement_annuel!=null?it.cout_fonctionnement_annuel:"";
  document.getElementById("f-detail-fonct").value=it?.detail_fonctionnement||"";
  const loc=it?.localisation||{};
  document.getElementById("f-loc-adresse").value=loc.adresse||"";
  document.getElementById("f-loc-parcelle").value=loc.parcelle_cadastrale||"";
  document.getElementById("f-loc-lat").value=loc.latitude||"";
  document.getElementById("f-loc-lon").value=loc.longitude||"";
  document.getElementById("f-abf").checked=it?.contexte_abf||false;
  document.getElementById("f-zone-protegee").value=it?.zone_protegee||"";
  document.getElementById("f-date-prest").value=it?.date_premier_contrat_prestataire||"";
  document.getElementById("f-travaux-demarres").checked=it?.travaux_demarres||false;

  // Échéancier
  renderEcheancierTable(it?.echeancier_phases||[]);

  // Badge complétude
  if(!isNew&&it){
    const c=calcItemCompletude(it);
    const badge=document.getElementById("item-completude-badge");
    badge.style.display="inline-block";
    badge.className="completude-item-badge "+(c.niveau==="complet"?"ci-complet":c.niveau==="partiel"?"ci-partiel":"ci-insuffisant");
    badge.textContent=c.niveau==="complet"?"🟢 Complet":c.niveau==="partiel"?"🟡 Partiel":"🔴 Insuffisant";
  } else {
    document.getElementById("item-completude-badge").style.display="none";
  }

  onContratChange();onAcompteChange();
  openModal("modal-item");
}

function onContratChange(){
  const contratId=document.querySelector('input[name="f-contrat"]:checked')?.value||"";
  document.getElementById("cor-details").style.display=contratId?"block":"none";
  if(contratId)updateSubvPreview();
  checkItemYearWarning();
}
function checkItemYearWarning(){
  const contratId=document.querySelector('input[name="f-contrat"]:checked')?.value||"";
  const warnEl=document.getElementById("contrat-year-warning");
  if(!contratId){warnEl.style.display="none";return;}
  const c=getContrat(contratId);
  if(!c){warnEl.style.display="none";return;}
  const annee=parseInt(document.getElementById("f-annee-dep").value);
  if(annee<c.annee_debut||annee>c.annee_fin){
    warnEl.textContent=`⚠️ Année ${annee} hors fenêtre du ${c.nom} (${c.annee_debut}–${c.annee_fin})`;
    warnEl.style.display="block";
  } else {
    warnEl.style.display="none";
  }
}
function onSubvOverrideChange(){
  const checked=document.getElementById("f-subv-override").checked;
  const sel=document.getElementById("f-annee-subv");
  sel.disabled=!checked;sel.style.opacity=checked?"1":"0.6";
  if(!checked)sel.value=defaultAnneeSubv();
}
function defaultAnneeSubv(){
  const next=parseInt(document.getElementById("f-annee-dep").value)+1;
  return String(Math.min(next,ANNEES[ANNEES.length-1]));
}
function onAnneDepChange(){
  if(!document.getElementById("f-subv-override").checked)
    document.getElementById("f-annee-subv").value=defaultAnneeSubv();
  updateSubvPreview();
  checkItemYearWarning();
}
function updateSubvPreview(){
  const contratId=document.querySelector('input[name="f-contrat"]:checked')?.value||"";
  if(!contratId)return;
  const c=getContrat(contratId);
  if(!c)return;
  const cout=parseFloat(document.getElementById("f-cout").value)||0;
  const editId=document.getElementById("edit-item-id").value;
  const corTot=state.items.filter(i=>i.contrat_id===contratId&&i.id!==editId&&i.actif!==false).reduce((s,i)=>s+i.cout_ht,0)+cout;
  const teff=corTot>c.plafond?c.plafond/corTot:1;
  const sv=cout*teff*c.taux;
  const anDep=parseInt(document.getElementById("f-annee-dep").value);
  const anSubv=parseInt(document.getElementById("f-annee-subv").value);
  const memeAnnee=Number.isFinite(anDep)&&Number.isFinite(anSubv)&&anSubv<=anDep
    ?`<br>⚠ Subvention encaissée en ${anSubv}, l'année même de la dépense : le solde n'est en général versé qu'après justification (N+1${anDep>=ANNEES[ANNEES.length-1]?", soit après "+ANNEES[ANNEES.length-1]+", hors plan":""}).`:"";
  document.getElementById("subv-preview").innerHTML=`Subvention ${esc(c.nom)} estimée : <strong>${fmt(Math.round(sv))}</strong>${corTot>c.plafond?` (écrêtage, assiette ${fmt(Math.round(corTot))})` :""}${memeAnnee}`;
}
function onAcompteChange(){
  const p=parseFloat(document.getElementById("f-acompte-pct").value)||0;
  document.getElementById("acompte-row").style.display=p>0?"grid":"none";
}
function saveItem(){
  const id=document.getElementById("edit-item-id").value;
  const cout=parseFloat(document.getElementById("f-cout").value)||0;
  // Un coût négatif abaissait l'assiette du contrat et faisait dépasser plafond × taux dans le plan
  if(cout<0){alert("Le coût HT ne peut pas être négatif. Pour une moins-value, diminuez le coût de l'opération concernée.");return;}
  const contratId=document.querySelector('input[name="f-contrat"]:checked')?.value||"";
  const ap=Math.min(100,Math.max(0,parseFloat(document.getElementById("f-acompte-pct").value)||0));
  // Partir de l'existant pour ne pas écraser les champs non affichés
  const existing=id?state.items.find(x=>x.id===id):null;
  const it={
    ...JSON.parse(JSON.stringify(DEFAULT_ITEM_FIELDS)),
    ...(existing||{}),
    // Champs core
    id:id||uid(),
    categorie:document.getElementById("f-cat").value,
    item:document.getElementById("f-item").value.trim(),
    cout_ht:cout,
    annee_depense:parseInt(document.getElementById("f-annee-dep").value),
    contrat_id:contratId||null,
    annee_subvention_cor:contratId?document.getElementById("f-annee-subv").value:null,
    acompte_pct:ap,
    annee_acompte:ap>0?document.getElementById("f-annee-acompte").value:null,
    fctva:document.getElementById("f-fctva").checked,
    actif:document.getElementById("f-actif").checked,
    taux_tva:(()=>{const v=parseFloat(document.getElementById("f-taux-tva").value);return isNaN(v)?null:v/100;})(),
    statut:document.getElementById("f-statut").value,
    notes:document.getElementById("f-notes").value.trim(),
    // Nouveaux champs v3
    description_technique:document.getElementById("f-desc-tech").value.trim(),
    objectifs_besoins:document.getElementById("f-objectifs").value.trim(),
    insertion_paysage_urbanisme:document.getElementById("f-insertion").value.trim(),
    niveau_etudes:document.getElementById("f-niveau-etudes").value,
    photos:getPhotosFromUI(),
    devis:getDevisFromUI(),
    performance_energetique:{
      niveau_vise:document.getElementById("f-pe-niveau").value.trim(),
      isolation:document.getElementById("f-pe-isolation").value.trim(),
      chauffage:document.getElementById("f-pe-chauffage").value.trim(),
      enr:document.getElementById("f-pe-enr").value.trim()
    },
    acces_abords:document.getElementById("f-acces").value.trim(),
    echeancier_phases:getEcheancierPhases(),
    cout_fonctionnement_annuel:(v=>v===''?null:(parseFloat(v)||0))(document.getElementById("f-cout-fonct").value.trim()),
    detail_fonctionnement:document.getElementById("f-detail-fonct").value.trim(),
    localisation:{
      adresse:document.getElementById("f-loc-adresse").value.trim(),
      parcelle_cadastrale:document.getElementById("f-loc-parcelle").value.trim(),
      latitude:parseFloat(document.getElementById("f-loc-lat").value)||null,
      longitude:parseFloat(document.getElementById("f-loc-lon").value)||null
    },
    contexte_abf:document.getElementById("f-abf").checked,
    zone_protegee:document.getElementById("f-zone-protegee").value.trim(),
    date_premier_contrat_prestataire:document.getElementById("f-date-prest").value,
    travaux_demarres:document.getElementById("f-travaux-demarres").checked,
    sans_emprise_physique:document.getElementById("f-sans-emprise").checked
  };
  if(!it.item){alert("Veuillez saisir une description.");return;}
  if(id){const i=state.items.findIndex(x=>x.id===id);if(i>=0)state.items[i]=it;else state.items.push(it);}
  else{state.items.push(it);}
  closeModal("modal-item");renderAll();saveState();
}
function toggleActif(id){
  const it=state.items.find(i=>i.id===id);
  if(!it)return;
  it.actif=it.actif===false;
  renderAll();saveState();
}
function delItem(id){
  const it=state.items.find(i=>i.id===id);
  if(it&&confirm(`Supprimer "${it.item}" ?`)){state.items=state.items.filter(i=>i.id!==id);renderAll();saveState();}
}

/* ---- Catégories Modal ---- */
function openCategoriesModal(){
  renderCategoriesModal();
  document.getElementById("modal-categories").classList.add("open");
}

function renderCategoriesModal(){
  document.getElementById("categories-tbody").innerHTML=state.categories.map((cat,i)=>{
    const count=state.items.filter(it=>it.categorie===cat).length;
    const canDel=count===0;
    return `<tr style="border-bottom:1px solid #f0f0f0">
      <td style="padding:6px 8px"><input type="text" value="${esc(cat)}"
        style="width:100%;border:1px solid #ddd;border-radius:4px;padding:4px 8px;font-size:.9rem"
        onblur="renameCategorie(${i},this.value.trim())"
        onkeydown="if(event.key==='Enter')this.blur()"></td>
      <td style="text-align:center;color:#666;font-size:.85rem;padding:6px 8px">${count}</td>
      <td style="padding:6px 4px;text-align:center">
        <button class="btn btn-danger btn-sm" onclick="deleteCategorie(${i})"
          ${canDel?'':'disabled title="Des items utilisent cette catégorie"'}
          style="${canDel?'':'opacity:.35;cursor:not-allowed'}">🗑</button>
      </td>
    </tr>`;
  }).join("");
}

function renameCategorie(idx,newName){
  if(!newName||newName===state.categories[idx])return;
  if(state.categories.some((c,i)=>i!==idx&&c===newName)){alert(`La catégorie "${newName}" existe déjà.`);renderCategoriesModal();return;}
  const old=state.categories[idx];
  state.categories[idx]=newName;
  state.items.forEach(it=>{if(it.categorie===old)it.categorie=newName;});
  renderCategoriesModal();
  saveState();
  renderItemsTab();
}

function deleteCategorie(idx){
  const cat=state.categories[idx];
  const count=state.items.filter(it=>it.categorie===cat).length;
  if(count>0){alert(`Impossible : ${count} item(s) utilisent "${cat}".\nRéassignez-les d'abord.`);return;}
  state.categories.splice(idx,1);
  renderCategoriesModal();
  saveState();
  renderItemsTab();
}

function addCategorie(){
  const input=document.getElementById("new-categorie-input");
  const name=input.value.trim();
  if(!name)return;
  if(state.categories.includes(name)){alert(`La catégorie "${name}" existe déjà.`);return;}
  state.categories.push(name);
  input.value="";
  renderCategoriesModal();
  saveState();
  renderItemsTab();
}

/* ---- Contrat Modal ---- */
function openContratModal(id){
  const c=getContrat(id);
  document.getElementById("contrat-modal-title").textContent=c?`Modifier ${c.nom}`:"Nouveau contrat";
  document.getElementById("edit-contrat-id").value=id||"";
  fillYearSelects();
  document.getElementById("c-nom").value=c?c.nom:"CoR";
  document.getElementById("c-couleur").value=c?c.couleur:"#2e7d32";
  document.getElementById("c-annee-debut").value=c?c.annee_debut:2026;
  document.getElementById("c-annee-fin").value=c?c.annee_fin:2031;
  document.getElementById("c-plafond").value=c?c.plafond:500000;
  document.getElementById("c-taux").value=c?Math.round(c.taux*100):70;
  document.getElementById("c-enjeux").value=c?c.enjeux_strategiques:"";
  document.getElementById("c-delib-date").value=c?c.date_deliberation_cor:"";
  document.getElementById("c-delib-num").value=c?c.numero_deliberation_cor:"";
  openModal("modal-contrat");
}
function saveContrat(){
  const id=document.getElementById("edit-contrat-id").value;
  const nom=document.getElementById("c-nom").value.trim()||id;
  const annee_debut=parseInt(document.getElementById("c-annee-debut").value);
  const annee_fin=parseInt(document.getElementById("c-annee-fin").value);
  const plafond=nombreOu(document.getElementById("c-plafond").value,500000);
  const taux=nombreOu(document.getElementById("c-taux").value,70)/100;
  if(plafond<=0){alert("Le plafond doit être supérieur à 0 €.");return;}
  if(taux<0||taux>1){alert("Le taux doit être compris entre 0 et 100 %.");return;}
  const couleur=document.getElementById("c-couleur").value;
  const enjeux_strategiques=document.getElementById("c-enjeux").value.trim();
  const date_deliberation_cor=document.getElementById("c-delib-date").value;
  const numero_deliberation_cor=document.getElementById("c-delib-num").value.trim();
  if(annee_fin<annee_debut){alert("L'année de fin doit être ≥ à l'année de début.");return;}
  const outsideItems=state.items.filter(i=>i.contrat_id===id&&(i.annee_depense<annee_debut||i.annee_depense>annee_fin));
  if(outsideItems.length>0){
    if(!confirm(`${outsideItems.length} item(s) seront hors-fenêtre :\n${outsideItems.map(i=>i.item).join(", ")}\n\nContinuer ?`))return;
  }
  const idx=state.contrats.findIndex(x=>x.id===id);
  if(idx>=0)state.contrats[idx]={...state.contrats[idx],nom,annee_debut,annee_fin,plafond,taux,couleur,enjeux_strategiques,date_deliberation_cor,numero_deliberation_cor};
  closeModal("modal-contrat");saveState();renderAll();
}
function addSecondContrat(){
  // Id unique obligatoire : "cor2" seulement s'il est libre (un id dupliqué corrompt calcCor/getContrat)
  const id=state.contrats.some(c=>c.id==="cor2")?"c"+uid():"cor2";
  const nom="CoR "+(state.contrats.length+1);
  state.contrats.push({id,nom,couleur:"#1565c0",annee_debut:2030,annee_fin:2033,plafond:500000,taux:0.70,enjeux_strategiques:"",date_deliberation_cor:"",numero_deliberation_cor:"",engagements:{}});
  saveState();renderAll();
}
function deleteContrat(id){
  if(state.contrats.length===1){alert("Impossible de supprimer le dernier contrat.");return;}
  const items=state.items.filter(i=>i.contrat_id===id);
  if(items.length>0){
    if(!confirm(`${items.length} items sont rattachés à ce contrat. Ils seront détachés (hors CoR). Continuer ?`))return;
    state.items.forEach(i=>{if(i.contrat_id===id)i.contrat_id=null;});
  }
  state.contrats=state.contrats.filter(c=>c.id!==id);
  saveState();renderAll();
}

/* ---- Emprunt Modal ---- */
function openEmpruntModal(id){
  const isNew=id===null;
  document.getElementById("emprunt-modal-title").textContent=isNew?"Ajouter un emprunt":"Modifier l'emprunt";
  document.getElementById("edit-emp-id").value=isNew?"":id;
  const emp=isNew?null:state.emprunts.find(e=>e.id===id);
  fillYearSelects();
  document.getElementById("e-nom").value=emp?emp.nom:"";
  document.getElementById("e-montant").value=emp?emp.montant:"";
  document.getElementById("e-annee").value=emp?emp.annee_souscription:"2027";
  document.getElementById("e-duree").value=emp?emp.duree_ans:15;
  document.getElementById("e-taux").value=emp?emp.taux:3.5;
  document.getElementById("e-type").value=emp?emp.type:"annuites_constantes";
  document.getElementById("e-mois").value=emp?(emp.mois_souscription||1):1;
  document.getElementById("e-differe").value=emp?(emp.differe_ans||0):0;
  openModal("modal-emprunt");
}
function saveEmprunt(){
  const id=document.getElementById("edit-emp-id").value;
  const dureeSaisie=nombreOu(document.getElementById("e-duree").value,15);
  if(dureeSaisie<1){alert("La durée de l'emprunt doit être d'au moins 1 an.");return;}
  if(nombreOu(document.getElementById("e-montant").value,0)<0){alert("Le montant de l'emprunt ne peut pas être négatif.");return;}
  const emp={id:id||uid(),nom:document.getElementById("e-nom").value.trim()||"Emprunt",montant:parseFloat(document.getElementById("e-montant").value)||0,annee_souscription:parseInt(document.getElementById("e-annee").value),mois_souscription:parseInt(document.getElementById("e-mois").value)||1,duree_ans:parseInt(document.getElementById("e-duree").value)||15,taux:parseFloat(document.getElementById("e-taux").value)||0,type:document.getElementById("e-type").value,differe_ans:parseInt(document.getElementById("e-differe").value)||0};
  if(id){const i=state.emprunts.findIndex(e=>e.id===id);if(i>=0)state.emprunts[i]=emp;}
  else{state.emprunts.push(emp);}
  closeModal("modal-emprunt");renderAll();saveState();
}
function delEmp(id){
  const emp=state.emprunts.find(e=>e.id===id);
  if(emp&&confirm(`Supprimer "${emp.nom}" ?`)){state.emprunts=state.emprunts.filter(e=>e.id!==id);renderAll();saveState();}
}

/* ---- Tabs ---- */
function switchTab(name,btn){
  document.querySelectorAll(".tab-panel").forEach(p=>p.classList.remove("active"));
  document.querySelectorAll(".tab-btn").forEach(b=>b.classList.remove("active"));
  document.getElementById("tab-"+name).classList.add("active");
  btn.classList.add("active");
  if(name==="charts")renderChartsTab();
  if(name==="contrats")renderContratsTab();
  if(name==="elus")renderElusTab();
  if(name==="commune")renderCommuneTab();
  if(name==="dossier")renderDossierTab();
}

async function renderElusTab(){
  const el=document.getElementById("elus-list");
  const moi=state.ui.userName||'';
  if(!moi){
    el.innerHTML=`<div style="padding:16px;background:#fff3cd;border-radius:8px;border:1px solid #ffc107">
      ⚠️ Choisissez ou créez une version avec le bouton <button class="btn btn-outline btn-sm" onclick="openUserPicker(false)">📁 Choisir une version</button> pour l'activer.
    </div>`;
    return;
  }
  el.innerHTML='<p style="color:#888">Chargement de la liste…</p>';
  try{
    const resp=await fetch(API_URL+'?action=list',{credentials:'include'});
    if(!resp.ok)throw new Error('HTTP '+resp.status);
    const list=await resp.json();
    if(!list.length){el.innerHTML='<p style="color:#888">Aucun fichier sur le serveur.</p>';return;}
    const fmt=d=>new Date(d).toLocaleString('fr-FR',{day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});
    let html=`<table style="width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.08)">
      <thead><tr style="background:#f0f4f8;font-size:.75rem;text-transform:uppercase;color:#666">
        <th style="padding:10px 14px;text-align:left">Version</th>
        <th style="padding:10px 14px;text-align:left">Dernière modif.</th>
        <th style="padding:10px 14px;text-align:right">Action</th>
      </tr></thead><tbody>`;
    for(const f of list){
      const estMoi=f.user===moi;
      html+=`<tr style="border-top:1px solid #e8edf2">
        <td style="padding:10px 14px;font-weight:${estMoi?'700':'400'}">${esc(f.label)}${estMoi?' <span style="font-size:.7rem;color:#2e7d32">(active)</span>':''}</td>
        <td style="padding:10px 14px;color:#555">${fmt(f.lastModified)}</td>
        <td style="padding:10px 14px;text-align:right">${estMoi?'—':`<button class="btn btn-outline btn-sm" onclick="dupliquerFichier('${esc(f.user)}')">⬇ Dupliquer</button>`}</td>
      </tr>`;
    }
    html+='</tbody></table>';
    el.innerHTML=html;
  }catch(err){el.innerHTML=`<p style="color:#dc2626">Erreur : ${err.message}</p>`;}
}

async function dupliquerFichier(fromUser){
  const moi=state.ui.userName||'';
  if(!moi){alert("Choisissez d'abord une version active.");return;}
  const label=fromUser===''?'Partagé':fromUser;
  if(!confirm(`Remplacer la version active par celle de "${label}" ?\nVotre travail actuel sera écrasé.`))return;
  await saveChain;
  // Travail non envoyé au serveur : le remplacement l'effacerait sans trace côté serveur.
  if(nonSynchro)sauvegarderCopieSecours(state);
  try{
    const resp=await fetch(`${API_URL}?action=copy&from=${encodeURIComponent(fromUser)}&to=${encodeURIComponent(moi)}`,
      {method:'POST',headers:{'X-CSRF-Token':CSRF_TOKEN},credentials:'include'});
    if(!resp.ok)throw new Error('HTTP '+resp.status);
    const server=await loadFromServer();
    if(server&&server.ok&&server.data&&server.data.items&&server.data.parametres){
      applyMigrated(migrateState(server.data));
      conflitServeur=false;modeSecours=null;marquerSynchro();
      saveState();renderAll();
      alert(`Fichier de "${label}" chargé ✓`);
    }else{
      alert("Fichier copié sur le serveur, mais rechargement impossible — rechargez la page.");
    }
  }catch(err){alert('Erreur : '+err.message);}
}

/* ---- Export / Import ---- */
// L'export porte le taux FCTVA réellement utilisé (le taux commun n'est pas dans state).
var donneesExport=()=>({...state,parametres:{...state.parametres,taux_fctva:tauxFctva()},lastModified:new Date().toISOString().slice(0,10)});
function exportJSON(){
  const data=donneesExport();
  triggerDownload(URL.createObjectURL(new Blob([JSON.stringify(data,null,2)],{type:"application/json"})),`contrat_rural_${data.lastModified}.json`);
}
function importJSON(ev){
  const file=ev.target.files[0];if(!file)return;
  const nbItems=state.items.length;
  if(!confirm(`Charger "${file.name}" remplacera toutes vos données actuelles (${nbItems} item(s)). Cette action est irréversible.\n\nContinuer ?`)){ev.target.value="";return;}
  const r=new FileReader();
  r.onload=e=>{
    try{
      const d=JSON.parse(e.target.result);
      if(!d.items||!d.parametres)throw new Error("Format invalide");
      const journalAvant=state.journalEnvois||[];
      applyMigrated(migrateState(d));
      // Le journal de la version courante est conservé (sinon des envois déjà arrivés
      // ne seraient plus reconnus et redeviendraient des « modifications non enregistrées »)
      state.journalEnvois=[...new Set([...journalAvant,...(state.journalEnvois||[])])].slice(-JOURNAL_MAX);
      remplacementChoisi=true; // la version serveur remplacée est épinglée sur le serveur
      renderAll();saveState();alert("Fichier chargé ✓");
    }catch(err){alert("Erreur: "+err.message);}
  };
  r.readAsText(file);ev.target.value="";
}

/* ===== ZONE COMMUNE ===== */
function renderCommuneTab(){
  const c=state.commune;
  const set=(id,v)=>{const el=document.getElementById(id);if(el)el.value=v||"";};
  const setChk=(id,v)=>{const el=document.getElementById(id);if(el)el.checked=!!v;};
  set("com-nom",c.nom);set("com-cp",c.code_postal);set("com-insee",c.code_insee);
  set("com-epci",c.epci);set("com-dept",c.departement);set("com-region",c.region);
  const popEl=document.getElementById("com-pop");if(popEl)popEl.value=c.population||0;
  const supEl=document.getElementById("com-superficie");if(supEl)supEl.value=c.superficie_km2||0;
  set("com-maire-prenom",c.maire?.prenom);set("com-maire-nom",c.maire?.nom);
  set("com-maire-email",c.maire?.courriel);set("com-maire-tel",c.maire?.telephone);
  set("com-addr-voie",c.adresse_mairie?.voie);set("com-addr-cp",c.adresse_mairie?.cp);
  set("com-presentation",c.presentation_generale);set("com-contexte",c.contexte_territorial);
  set("com-urba-type",c.documents_urbanisme?.type);set("com-urba-date",c.documents_urbanisme?.date_approbation);
  setChk("com-urba-revision",c.documents_urbanisme?.en_revision);
  updateCommuneCompletude();
}

function saveCommuneField(key,val){state.commune[key]=val;updateCommuneCompletude();saveState();}

function saveCommuneNested(obj,key,val){
  if(!state.commune[obj])state.commune[obj]={};
  state.commune[obj][key]=val;
  updateCommuneCompletude();saveState();
}

function calcCommuneCompletude(){
  const c=state.commune;
  const requis=[
    c.nom,c.code_postal,c.epci,c.population>0,
    c.maire?.nom,c.presentation_generale,
    state.contrats.some(ct=>ct.date_deliberation_cor)
  ];
  const remplis=requis.filter(Boolean).length;
  return Math.round(remplis/requis.length*100);
}

function updateCommuneCompletude(){
  const pct=calcCommuneCompletude();
  const fill=document.getElementById("commune-completude-fill");
  const badge=document.getElementById("commune-completude-badge");
  if(!fill||!badge)return;
  fill.style.width=pct+"%";
  const color=pct>=80?"#2e7d32":pct>=40?"#e65100":"#dc2626";
  fill.style.background=color;
  const cls=pct>=80?"completude-ok":pct>=40?"completude-partiel":"completude-ko";
  badge.className="completude-badge "+cls;
  badge.textContent=pct+"% rempli";
}

/* ===== ZONE ITEM ENRICHI ===== */
function calcItemCompletude(item){
  const sansEmprise=!!item.sans_emprise_physique;
  const champs=[
    item.item?.trim(),
    item.cout_ht>0,
    item.description_technique?.trim(),
    item.echeancier_phases?.length>0,
    item.cout_fonctionnement_annuel!=null,
    item.localisation?.adresse?.trim(),
    item.devis?.length>0  // Critère B — toujours obligatoire
  ];
  if(!sansEmprise){
    champs.push(item.photos?.length>0);  // Critère C — sauf dispense
  }
  const remplis=champs.filter(Boolean).length;
  const pct=Math.round(remplis/champs.length*100);
  const niveau=pct===100?"complet":pct>=50?"partiel":"insuffisant";
  const manques=[];
  if(!(item.devis?.length>0))manques.push("devis");
  if(!sansEmprise&&!(item.photos?.length>0))manques.push("photos");
  return{niveau,pct,manques};
}

const PHASES_LABELS=["Études","APS","APD","PRO","DCE","Travaux","Réception"];

function renderEcheancierTable(phases){
  const tbody=document.getElementById("echeancier-tbody");
  if(!tbody)return;
  // L'alerte d'écart est recalculée pour CETTE fiche (sinon celle de la fiche précédente restait affichée)
  if(!phases||!phases.length){tbody.innerHTML="";checkEcheancierBalance();return;}
  tbody.innerHTML=phases.map((ph,i)=>`<tr>
    <td><select onchange="checkEcheancierBalance()">${PHASES_LABELS.map(l=>`<option${l===ph.label?" selected":""}>${esc(l)}</option>`).join("")}</select></td>
    <td><input type="text" value="${esc(ph.debut)}" placeholder="mm/aaaa" style="width:90px" /></td>
    <td><input type="text" value="${esc(ph.fin)}" placeholder="mm/aaaa" style="width:90px" /></td>
    <td><input type="number" value="${Number(ph.montant)||0}" min="0" step="100" oninput="checkEcheancierBalance()" /></td>
    <td><button class="btn btn-danger btn-sm" onclick="removeEcheancierRow(this)">✕</button></td>
  </tr>`).join("");
  checkEcheancierBalance();
}

function addEcheancierRow(){
  const tbody=document.getElementById("echeancier-tbody");
  const tr=document.createElement("tr");
  tr.innerHTML=`
    <td><select onchange="checkEcheancierBalance()">${PHASES_LABELS.map(l=>`<option>${l}</option>`).join("")}</select></td>
    <td><input type="text" placeholder="mm/aaaa" style="width:90px" /></td>
    <td><input type="text" placeholder="mm/aaaa" style="width:90px" /></td>
    <td><input type="number" value="0" min="0" step="100" oninput="checkEcheancierBalance()" /></td>
    <td><button class="btn btn-danger btn-sm" onclick="removeEcheancierRow(this)">✕</button></td>`;
  tbody.appendChild(tr);
}

function removeEcheancierRow(btn){btn.closest("tr").remove();checkEcheancierBalance();}

function getEcheancierPhases(){
  const rows=document.querySelectorAll("#echeancier-tbody tr");
  return Array.from(rows).map(tr=>{
    const cells=tr.querySelectorAll("td");
    return{
      label:cells[0].querySelector("select").value,
      debut:cells[1].querySelector("input").value.trim(),
      fin:cells[2].querySelector("input").value.trim(),
      montant:parseFloat(cells[3].querySelector("input").value)||0
    };
  });
}

function checkEcheancierBalance(){
  const phases=getEcheancierPhases();
  const total=phases.reduce((s,p)=>s+p.montant,0);
  const cout=parseFloat(document.getElementById("f-cout").value)||0;
  const warn=document.getElementById("echeancier-warn");
  if(!warn)return;
  if(phases.length>0&&cout>0&&Math.abs(total-cout)/cout>0.05){
    warn.style.display="block";
    warn.textContent=`⚠ Somme des phases (${fmt(Math.round(total))}) ≠ coût total (${fmt(cout)}) — écart > 5%`;
  } else {warn.style.display="none";}
}

/* ===== ZONE DOSSIER CoR ===== */
function saveEngagement(key,val){
  const c=getContrat(getActiveDossierContratId());
  if(c){
    // Première écriture : hériter de l'ancien format global pour ne rien perdre
    if(!c.engagements)c.engagements={...(state.parametres.engagements||{})};
    c.engagements[key]=val;
  }else{
    if(!state.parametres.engagements)state.parametres.engagements={};
    state.parametres.engagements[key]=val;
  }
  saveState();
  if(document.getElementById("tab-dossier").classList.contains("active"))renderDossierTab();
}

function renderDossierTab(){
  // Sélecteur de contrat
  if(!state.contrats.find(c=>c.id===state.ui.dossierContratId))
    state.ui.dossierContratId=state.contrats[0]?.id||"cor1";
  const selWrap=document.getElementById("dossier-contrat-selector-wrap");
  if(selWrap){
    selWrap.innerHTML=`<div class="card" style="margin-bottom:12px">
      <div class="card-header" style="flex-wrap:wrap;gap:10px">
        <span class="card-title">📁 Dossier de candidature</span>
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
          <span style="font-weight:600;color:#555">Contrat concerné :</span>
          ${state.contrats.map(c=>`<label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:600">
            <input type="radio" name="dossier-cor-radio" value="${esc(c.id)}" ${state.ui.dossierContratId===c.id?"checked":""}
              onchange="state.ui.dossierContratId=this.value;saveState();renderDossierTab()">
            <span style="color:${c.couleur}">${esc(c.nom)}</span>
            <span style="font-size:.8rem;color:#888;font-weight:400">(${c.annee_debut}–${c.annee_fin})</span>
          </label>`).join("")}
        </div>
      </div>
    </div>`;
  }
  const contratActif=state.contrats.find(c=>c.id===state.ui.dossierContratId)||state.contrats[0];
  const titleEl=document.getElementById("dossier-checklist-title");
  if(titleEl)titleEl.textContent=`📋 Checklist — Dossier ${contratActif?.nom||"CoR"}`;

  // Remplir les checkboxes engagements (propres au contrat sélectionné)
  const eng=getEngagements(state.ui.dossierContratId);
  const chks=[
    ["eng-duree","duree_3ans"],["eng-fonct","frais_fonctionnement"],
    ["eng-nc","non_commencement"],["eng-dest","maintien_destination"],
    ["eng-mention","mention_region"],["eng-ccpl","courrier_ccpl"],
    ["eng-ddfip","avis_ddfip"],["eng-abf","avis_abf"]
  ];
  chks.forEach(([elId,key])=>{const el=document.getElementById(elId);if(el)el.checked=!!eng[key];});
  const dates=[["eng-ccpl-date","date_courrier_ccpl"],["eng-ddfip-date","date_avis_ddfip"],["eng-abf-date","date_avis_abf"]];
  dates.forEach(([elId,key])=>{const el=document.getElementById(elId);if(el)el.value=eng[key]||"";});

  // Checklist
  const items=calcChecklist(state.ui.dossierContratId);
  const ok=items.filter(i=>i.statut==="ok").length;
  const total=items.length;
  const pct=Math.round(ok/total*100);
  const badge=document.getElementById("dossier-score-badge");
  if(badge){
    const cls=pct>=80?"dossier-score-ok":pct>=50?"dossier-score-warn":"dossier-score-ko";
    badge.innerHTML=`<span class="dossier-score ${cls}">${ok}/${total}</span> <span style="font-size:.8rem;color:#888">pièces prêtes</span>`;
  }
  const tbody=document.getElementById("dossier-checklist-tbody");
  if(tbody){
    tbody.innerHTML=items.map(it=>{
      const icon=it.statut==="ok"?`<span class="statut-ok">✅</span>`:it.statut==="warn"?`<span class="statut-warn">⚠️</span>`:`<span class="statut-ko">❌</span>`;
      const link=it.lien?`<span class="checklist-link" onclick="${it.lien}">${it.source}</span>`:it.source;
      const manq=it.manquants?.length?`<div class="manquants-list">${it.manquants.map(esc).join(" · ")}</div>`:"";
      return`<tr><td>${esc(it.piece)}</td><td style="text-align:center">${icon}</td><td>${link}</td><td>${manq}</td></tr>`;
    }).join("");
  }
}

function calcChecklist(contratId){
  contratId=contratId||getActiveDossierContratId();
  const c=state.commune;
  const eng=getEngagements(contratId);
  const itemsCor=state.items.filter(i=>i.contrat_id===contratId&&i.actif!==false);
  const check=(ok,warn,manquants,piece,source,lien)=>({piece,statut:ok?"ok":warn?"warn":"ko",source,lien,manquants:ok?[]:manquants});

  const items=[
    (()=>{
      const contratActif=state.contrats.find(ct=>ct.id===contratId)||state.contrats[0];
      const ok=!!(contratActif?.date_deliberation_cor);
      const manq=ok?[]:["Date de délibération manquante","Numéro de délibération manquant"];
      return check(ok,false,manq,"Délibération CoR du Conseil Municipal","Onglet Contrats","switchTab('contrats',document.querySelector('[onclick*=contrats]'))");
    })(),
    (()=>{
      const ok=!!(c.presentation_generale?.trim()&&c.population>0&&c.maire?.nom);
      const manq=[];
      if(!c.presentation_generale?.trim())manq.push("Présentation générale manquante");
      if(!c.population)manq.push("Population manquante");
      if(!c.maire?.nom)manq.push("Nom du maire manquant");
      return check(ok,manq.length>0&&manq.length<3,manq,"Présentation de la commune","Onglet Commune","switchTab('commune',document.querySelector('[onclick*=commune]'))");
    })(),
    (()=>{
      const ok=itemsCor.length>0;
      return check(ok,false,ok?[]:["Aucune opération rattachée à un CoR"],"Programme des opérations (au moins 1 item CoR)","Onglet Items","switchTab('items',document.querySelector('[onclick*=items]'))");
    })(),
    (()=>{return{piece:"Plan de financement pluriannuel",statut:"ok",source:"Onglet Plan de financement",lien:"switchTab('plan',document.querySelector('[onclick*=plan]'))",manquants:[]};})(),
    (()=>{
      const phases=itemsCor.flatMap(i=>i.echeancier_phases||[]);
      const ok=phases.length>0;
      return check(ok,false,ok?[]:["Aucune phase d'échéancier renseignée dans les fiches items"],"Échéancier global des opérations","Onglet Items (fiches)","switchTab('items',document.querySelector('[onclick*=items]'))");
    })(),
    (()=>{
      const requis=["duree_3ans","frais_fonctionnement","non_commencement","maintien_destination","mention_region"];
      const nb=requis.filter(k=>eng[k]).length;
      const ok=nb===requis.length;
      const warn=nb>0&&nb<requis.length;
      const manq=requis.filter(k=>!eng[k]).map(k=>({duree_3ans:"Durée 5 ans",frais_fonctionnement:"Frais fonctionnement",non_commencement:"Non-commencement",maintien_destination:"Maintien destination",mention_region:"Mention Région/Dépt"}[k]));
      return check(ok,warn,manq,"Engagements du bénéficiaire (5 engagements)","Onglet Dossier CoR","");
    })(),
    ...itemsCor.map(it=>{
      const comp=calcItemCompletude(it);
      const ok=comp.niveau==="complet";
      const warn=comp.niveau==="partiel";
      // Mêmes critères que calcItemCompletude (sinon ⚠ sans élément manquant affiché)
      const manq=[];
      if(!it.item?.trim())manq.push("intitulé");
      if(!(it.cout_ht>0))manq.push("coût HT");
      if(!it.description_technique?.trim())manq.push("description technique");
      if(!it.echeancier_phases?.length)manq.push("échéancier");
      if(it.cout_fonctionnement_annuel==null)manq.push("coût de fonctionnement");
      if(!it.localisation?.adresse?.trim())manq.push("localisation");
      comp.manques.forEach(m=>manq.push(m));
      return check(ok,warn,manq,`Dossier technique : ${it.item}`,"Onglet Items","switchTab('items',document.querySelector('[onclick*=items]'))");
    }),
    (()=>{
      const ok=!!(eng.courrier_ccpl&&eng.date_courrier_ccpl);
      return check(ok,!!eng.courrier_ccpl,ok?[]:["Courrier non envoyé ou date manquante"],"Courrier d'information CCPL","Onglet Dossier CoR","");
    })(),
    (()=>{
      const ok=!!(eng.avis_ddfip&&eng.date_avis_ddfip);
      return check(ok,!!eng.avis_ddfip,ok?[]:["Avis non reçu ou date manquante"],"Avis DDFiP (Direction Départementale des Finances Publiques)","Onglet Dossier CoR","");
    })(),
    (()=>{
      const hasAbf=itemsCor.some(i=>i.contexte_abf);
      if(!hasAbf)return{piece:"Avis ABF (non applicable)",statut:"ok",source:"—",lien:"",manquants:[]};
      const ok=!!(eng.avis_abf&&eng.date_avis_abf);
      return check(ok,!!eng.avis_abf,ok?[]:["Opérations en zone ABF : avis requis"],"Avis ABF (Architecte des Bâtiments de France)","Onglet Dossier CoR","");
    })(),
    (()=>{
      const itemsNeedingPhoto=itemsCor.filter(i=>!i.sans_emprise_physique);
      const hasDossierPhoto=itemsNeedingPhoto.length===0||itemsNeedingPhoto.every(i=>i.photos?.length>0);
      const partialPhoto=!hasDossierPhoto&&itemsNeedingPhoto.some(i=>i.photos?.length>0);
      const missingPhotoCount=itemsNeedingPhoto.filter(i=>!(i.photos?.length>0)).length;
      return check(hasDossierPhoto,partialPhoto,hasDossierPhoto?[]:[`${missingPhotoCount} item(s) sans photos`],"Dossier photographique (état actuel des sites)","Onglet Items (fiches)","switchTab('items',document.querySelector('[onclick*=items]'))");
    })(),
    (()=>{
      const itemsNeedingDevis=itemsCor.filter(i=>i.niveau_etudes&&["APS","APD","PRO","DCE"].includes(i.niveau_etudes));
      const hasRequiredDevis=itemsNeedingDevis.length===0||itemsNeedingDevis.every(i=>i.devis?.length>0);
      const missingDevis=itemsNeedingDevis.filter(i=>!i.devis?.length>0).length;
      return check(hasRequiredDevis,false,hasRequiredDevis?[]:missingDevis>0?[`Opérations APS+ sans devis : ${missingDevis} item(s)`]:[],"Devis quantitatifs par lot + plans (niveau APS minimum)","Onglet Items (fiches)","switchTab('items',document.querySelector('[onclick*=items]'))");
    })(),
  ];
  return items;
}

/* ===== ZONE UPLOAD ===== */
function renderAttachedFiles(files, containerId){
  const div=document.getElementById(containerId);
  if(!div)return;
  if(!files?.length){div.innerHTML='<span class="fichier-list-empty">Aucun fichier</span>';return;}
  div.innerHTML=files.map(f=>{
    const isImg=/\.(jpg|jpeg|png|gif|webp)$/i.test(f);
    const url=`api/file.php?name=${encodeURIComponent(f)}`; // session requise (uploads/ fermé)
    // Format actuel : itemId_photos|devis_hash8_nom — ancien format : itemId_hash8_nom
    const label=f.replace(/^[^_]+_(?:photos|devis)_[a-f0-9]{8}_/,'').replace(/^[^_]+_[a-f0-9]{8}_/,'');
    return`<div class="fichier-item" data-name="${esc(f)}">
      ${isImg
        ?`<a href="${url}" target="_blank"><img src="${url}" class="fichier-thumb" alt="${esc(label)}" onerror="this.style.display='none'"></a>`
        :`<a href="${url}" target="_blank" title="Ouvrir ${esc(label)}"><span class="fichier-icon">📄</span></a>`}
      <span class="fichier-name" title="${esc(label)}">${esc(label)}</span>
      <button type="button" class="fichier-del" onclick="deleteFichier(this.closest('.fichier-item'))" title="Retirer de l'item">✕</button>
    </div>`;
  }).join('');
}

function getPhotosFromUI(){
  const div=document.getElementById('f-photos-list');
  if(!div)return[];
  return Array.from(div.querySelectorAll('.fichier-item[data-name]')).map(el=>el.dataset.name);
}

function getDevisFromUI(){
  const div=document.getElementById('f-devis-list');
  if(!div)return[];
  return Array.from(div.querySelectorAll('.fichier-item[data-name]')).map(el=>el.dataset.name);
}

async function uploadItemFiles(input, fileType='photos'){
  if(!input.files.length)return;
  const nbSelectionnes=input.files.length;
  const progressId=fileType==='photos'?'f-photos-upload-progress':'f-devis-upload-progress';
  const progress=document.getElementById(progressId);
  const itemId=document.getElementById('edit-item-id').value||'tmp';
  const seq=ficheItemSeq;
  const fd=new FormData();
  fd.append('item_id',itemId);
  fd.append('file_type',fileType);
  Array.from(input.files).forEach(f=>fd.append('files[]',f));
  progress.style.display='inline';
  progress.textContent='Envoi en cours…';
  try{
    const resp=await fetch('api/upload.php',{method:'POST',headers:{'X-CSRF-Token':CSRF_TOKEN},credentials:'include',body:fd});
    if(!resp.ok){
      const err=await resp.json().catch(()=>({}));
      progress.textContent=`⚠ Erreur serveur : ${err.error||resp.status}`;
      setTimeout(()=>{progress.style.display='none';},4000);
      input.value='';return;
    }
    const data=await resp.json();
    // Fiche fermée ou remplacée pendant l'envoi : on rattache à l'item d'origine,
    // jamais à la fiche ouverte entre-temps.
    const ficheChangee=seq!==ficheItemSeq||!document.getElementById('modal-item').classList.contains('open');
    if(ficheChangee){
      const orig=state.items.find(i=>i.id===itemId);
      const noms=data.uploaded||[];
      if(orig&&noms.length){
        orig[fileType]=[...(orig[fileType]||[]),...noms];
        saveState();renderAll();
        alert(`${noms.length} fichier(s) envoyé(s) après la fermeture de la fiche : rattaché(s) à « ${orig.item} ».`);
      }else if(noms.length){
        alert(`La fiche a été fermée avant la fin de l'envoi : ${noms.length} fichier(s) non rattaché(s). Rouvrez la fiche et ajoutez-les à nouveau.`);
      }
      progress.style.display='none';
      input.value='';return;
    }
    if(fileType==='photos'){
      renderAttachedFiles([...getPhotosFromUI(),...(data.uploaded||[])],'f-photos-list');
    }else{
      renderAttachedFiles([...getDevisFromUI(),...(data.uploaded||[])],'f-devis-list');
    }
    refreshItemManquesAlert();
    const nbEnvoyes=data.uploaded?.length||0;
    if(nbEnvoyes===nbSelectionnes){
      progress.textContent=`✓ ${nbEnvoyes} fichier(s) envoyé(s)`;
      setTimeout(()=>{progress.style.display='none';},2500);
    }else{
      progress.textContent=`⚠ ${nbEnvoyes}/${nbSelectionnes} envoyé(s) — fichier(s) refusé(s) (type non accepté ou > 10 Mo)`;
      setTimeout(()=>{progress.style.display='none';},6000);
    }
  }catch(e){
    progress.textContent='⚠ Erreur réseau';
    setTimeout(()=>{progress.style.display='none';},3000);
  }
  input.value='';
}

function onSansEmpriseChange(){refreshItemManquesAlert();}

function refreshItemManquesAlert(photosCount,devisCount){
  const sansEmprise=document.getElementById('f-sans-emprise')?.checked;
  const photos=photosCount??document.querySelectorAll('#f-photos-list .fichier-item[data-name]').length;
  const devis=devisCount??document.querySelectorAll('#f-devis-list .fichier-item[data-name]').length;
  const manques=[];
  if(!devis)manques.push("⚠️ Devis manquant");
  if(!sansEmprise&&!photos)manques.push("⚠️ Photo de l'existant manquante");
  const el=document.getElementById('item-manques-alert');
  if(!el)return;
  if(!manques.length){el.style.display='none';el.innerHTML='';return;}
  el.style.display='block';
  el.innerHTML=`<div style="background:#fff3cd;border:1px solid #ffc107;border-radius:6px;padding:8px 12px;font-size:.85rem;color:#856404">${manques.join(' &nbsp;·&nbsp; ')}</div>`;
}

// Retire le fichier de l'item (effectif à l'enregistrement de la fiche).
// Le fichier physique n'est PAS supprimé du serveur : les fichiers dupliqués
// entre élus partagent les mêmes uploads, et Annuler doit rester sans effet.
function deleteFichier(el){
  el.remove();
  const photosList=document.getElementById('f-photos-list');
  if(photosList&&!photosList.querySelectorAll('.fichier-item[data-name]').length)photosList.innerHTML='<span class="fichier-list-empty">Aucun fichier</span>';
  const devisList=document.getElementById('f-devis-list');
  if(devisList&&!devisList.querySelectorAll('.fichier-item[data-name]').length)devisList.innerHTML='<span class="fichier-list-empty">Aucun fichier</span>';
  refreshItemManquesAlert();
}

/* ===== ZONE PDF ===== */
// La police standard de jsPDF (Helvetica, WinAnsi) ne connaît pas certains caractères.
// Un seul caractère inconnu fait encoder TOUTE la chaîne sur 2 octets : l'espace fine
// insécable U+202F de toLocaleString("fr-FR") sortait « 485 /000 € », ☑/☐ sortaient « & ».
const PDF_REMPLACEMENTS={"\u202F":" ","\u00A0":" ","\u2009":" ","\u2007":" ","\u2002":" ","\u2003":" ",
  "☑":"[X]","☐":"[ ]","✓":"v","✔":"v","✗":"x","≥":">=","≤":"<=","≠":"<>","→":"->","←":"<-","⚠":"/!\\","\u2212":"-"};
function pdfTexte(t){
  return String(t??"")
  .replace(/[\u202F\u00A0\u2009\u2007\u2002\u2003☑☐✓✔✗≥≤≠→←⚠\u2212]/g,ch=>PDF_REMPLACEMENTS[ch])
  // Tout autre caractère hors WinAnsi (émojis…) est retiré plutôt que de corrompre la ligne.
  .replace(/[^\n\r\t\x20-\x7E\xA0-\xFF€‚ƒ„…†‡ˆ‰Š‹ŒŽ‘’“”•–—˜™š›œžŸ]/gu,"");
}
function nouveauPDF(){
  const {jsPDF}=window.jspdf;
  const doc=new jsPDF({orientation:"portrait",unit:"mm",format:"a4"});
  const text=doc.text.bind(doc),split=doc.splitTextToSize.bind(doc),largeur=doc.getTextWidth.bind(doc);
  doc.text=(t,...a)=>text(Array.isArray(t)?t.map(pdfTexte):pdfTexte(t),...a);
  doc.splitTextToSize=(t,...a)=>split(pdfTexte(t),...a);
  doc.getTextWidth=t=>largeur(pdfTexte(t));
  return doc;
}
// Date ISO (AAAA-MM-JJ, champ <input type=date>) → JJ/MM/AAAA
const dateFR=d=>{const m=/^(\d{4})-(\d{2})-(\d{2})$/.exec(String(d||""));return m?`${m[3]}/${m[2]}/${m[1]}`:String(d||"");};
function pdfHelpers(doc){
  const margin=20,pageW=210,maxW=pageW-2*margin;
  let y=25,pageNum=1;
  const commune=state.commune;

  const addHeader=()=>{
    doc.setFontSize(8);doc.setTextColor(150,150,150);
    doc.text(`Mairie de ${commune.nom} — Dossier de candidature Contrat Rural`,margin,8);
    doc.setTextColor(0,0,0);
  };
  const addFooter=()=>{
    doc.setFontSize(8);doc.setTextColor(150,150,150);
    doc.text(`Page ${pageNum}`,pageW/2,290,{align:"center"});
    doc.setTextColor(0,0,0);
  };
  const newPage=()=>{addFooter();doc.addPage();pageNum++;y=28;addHeader();};
  const checkPB=(h=15)=>{if(y+h>282)newPage();};

  const h1=(txt)=>{checkPB(18);doc.setFontSize(15);doc.setFont(undefined,"bold");doc.setTextColor(26,58,92);doc.text(txt,margin,y);y+=5;doc.setDrawColor(26,58,92);doc.line(margin,y,pageW-margin,y);y+=8;doc.setTextColor(0,0,0);doc.setFont(undefined,"normal");};
  const h2=(txt)=>{checkPB(22);doc.setFontSize(11);doc.setFont(undefined,"bold");doc.setTextColor(46,125,50);doc.text(txt,margin,y);y+=7;doc.setTextColor(0,0,0);doc.setFont(undefined,"normal");};
  // Ligne par ligne : un paragraphe plus long que la page continue sur la suivante
  // (au lieu de sortir de la feuille), avec police et couleur rétablies après l'en-tête.
  const p=(txt,indent=0)=>{
    doc.setFontSize(10);doc.setFont(undefined,"normal");
    const couleur=doc.getTextColor();
    const lines=doc.splitTextToSize(String(txt??""),maxW-indent);
    lines.forEach(l=>{
      if(y+5>282){newPage();doc.setFontSize(10);doc.setFont(undefined,"normal");doc.setTextColor(couleur);}
      doc.text(l,margin+indent,y);y+=5;
    });
    y+=2;
  };
  const kv=(k,v)=>{checkPB(7);doc.setFontSize(10);doc.setFont(undefined,"bold");doc.text(k+" : ",margin,y);const kw=doc.getTextWidth(k+" : ");doc.setFont(undefined,"normal");doc.text(String(v||"—"),margin+kw,y);y+=6;};
  const sp=(h=5)=>{y+=h;};
  const line=()=>{checkPB(5);doc.setDrawColor(220,220,220);doc.line(margin,y,pageW-margin,y);y+=5;doc.setDrawColor(0,0,0);};
  return{addHeader,addFooter,newPage,h1,h2,p,kv,sp,line,margin,pageW,maxW,get y(){return y;},set y(v){y=v;}};
}

function buildDossierPDF(contratId){
  contratId=contratId||getActiveDossierContratId();
  const contrat=state.contrats.find(c=>c.id===contratId)||state.contrats[0];
  const doc=nouveauPDF();
  const {addHeader,newPage,h1,h2,p,kv,sp,line,margin,pageW,maxW}=pdfHelpers(doc);
  const c=state.commune;
  const today=new Date().toLocaleDateString("fr-FR");

  // Page de garde
  addHeader();
  let y=55;
  doc.setFontSize(22);doc.setFont(undefined,"bold");doc.setTextColor(26,58,92);
  doc.text("Dossier de candidature",pageW/2,y,{align:"center"});y+=10;
  doc.setFontSize(18);doc.text(`${contrat?.nom||"Contrat Rural"} (${contrat?.annee_debut}–${contrat?.annee_fin})`,pageW/2,y,{align:"center"});y+=15;
  doc.setFontSize(14);doc.setFont(undefined,"normal");doc.setTextColor(0,0,0);
  doc.text(`Commune de ${c.nom}`,pageW/2,y,{align:"center"});y+=8;
  doc.setFontSize(11);doc.text(`${c.departement} — ${c.region}`,pageW/2,y,{align:"center"});y+=15;
  doc.setFontSize(10);doc.setTextColor(100,100,100);
  if(contrat?.date_deliberation_cor)doc.text(`Délibération n° ${contrat.numero_deliberation_cor||"—"} du ${dateFR(contrat.date_deliberation_cor)}`,pageW/2,y,{align:"center"}),y+=6;
  doc.text(`Généré le ${today}`,pageW/2,y,{align:"center"});

  // Section 1 : Commune
  newPage();
  h1("1. Présentation de la commune");
  kv("Commune",`${c.nom} (${c.code_postal})`);
  kv("Code INSEE",c.code_insee);kv("EPCI",c.epci);
  kv("Population",c.population?`${c.population.toLocaleString("fr-FR")} hab.`:"—");
  kv("Superficie",c.superficie_km2?`${Number(c.superficie_km2).toLocaleString("fr-FR")} km²`:"—");
  kv("Maire",`${c.maire?.prenom||""} ${c.maire?.nom||"—"}`.trim());
  if(c.adresse_mairie?.voie)kv("Adresse mairie",[c.adresse_mairie.voie,c.adresse_mairie.cp,c.adresse_mairie.ville].filter(Boolean).join(", "));
  if(c.maire?.courriel)kv("Courriel",c.maire.courriel);
  if(c.maire?.telephone)kv("Téléphone",c.maire.telephone);
  sp();
  if(c.presentation_generale){h2("Présentation générale");p(c.presentation_generale);}
  if(c.contexte_territorial){sp(3);h2("Contexte territorial");p(c.contexte_territorial);}
  if(contrat?.enjeux_strategiques){sp(3);h2("Enjeux stratégiques");p(contrat.enjeux_strategiques);}
  if(c.documents_urbanisme?.type){sp(3);h2("Document d'urbanisme");kv("Type",c.documents_urbanisme.type);if(c.documents_urbanisme.date_approbation)kv("Approuvé le",dateFR(c.documents_urbanisme.date_approbation));}

  // Section 2 : Engagements
  newPage();
  h1("2. Engagements du bénéficiaire");
  const eng=getEngagements(contratId);
  [["duree_3ans","Réalisation dans un délai de 5 ans après approbation du contrat"],
   ["frais_fonctionnement","Prise en charge des frais de fonctionnement et d'entretien"],
   ["non_commencement","Non-commencement des travaux avant approbation"],
   ["maintien_destination","Maintien de la destination des équipements pendant 10 ans"],
   ["mention_region","Mention Région IDF + Département 91 sur les communications"]
  ].forEach(([k,txt])=>{
    const ok=!!eng[k];
    p(`${ok?"☑":"☐"} ${txt}`);
  });

  // Section 3 : Programme
  newPage();
  h1(`3. Programme des opérations — ${contrat?.nom||"CoR"}`);
  const itemsCor=state.items.filter(i=>i.contrat_id===contratId&&i.actif!==false);
  itemsCor.forEach((it,idx)=>{
    sp(2);h2(`Opération ${idx+1} : ${it.item}`);
    kv("Catégorie",it.categorie);kv("Contrat",getContrat(it.contrat_id)?.nom||it.contrat_id);
    kv("Coût HT",fmt(it.cout_ht));kv("Subvention estimée",fmt(Math.round(subvItem(it))));
    kv("Année de dépense",it.annee_depense);kv("Statut",it.statut);
    if(it.niveau_etudes)kv("Niveau d'études",it.niveau_etudes);
    if(it.description_technique){sp(2);p(it.description_technique,5);}
    if(it.objectifs_besoins)p(`Objectifs et besoins : ${it.objectifs_besoins}`,5);
    if(it.insertion_paysage_urbanisme)p(`Insertion paysagère et urbanisme : ${it.insertion_paysage_urbanisme}`,5);
    const pe=it.performance_energetique||{};
    [["niveau_vise","Performance énergétique visée"],["isolation","Isolation"],["chauffage","Chauffage"],["enr","Énergies renouvelables"]]
      .forEach(([k,lib])=>{if(pe[k])p(`${lib} : ${pe[k]}`,5);});
    if(it.acces_abords)p(`Accès et abords : ${it.acces_abords}`,5);
    if(it.localisation?.adresse)kv("Localisation",it.localisation.adresse);
    if(it.localisation?.parcelle_cadastrale)kv("Parcelle cadastrale",it.localisation.parcelle_cadastrale);
    if(it.contexte_abf)kv("Périmètre ABF","Oui — avis de l'ABF requis");
    if(it.zone_protegee)kv("Zone protégée",it.zone_protegee);
    if(it.cout_fonctionnement_annuel!=null&&it.cout_fonctionnement_annuel!=="")kv("Fonctionnement annuel",fmt(Number(it.cout_fonctionnement_annuel)));
    if(it.detail_fonctionnement)p(`Détail du fonctionnement : ${it.detail_fonctionnement}`,5);
    if(it.echeancier_phases?.length){
      sp(2);doc.setFontSize(9);doc.setTextColor(80,80,80);
      it.echeancier_phases.forEach(ph=>p(`  • ${ph.label} : ${ph.debut||"?"}–${ph.fin||"?"} — ${fmt(ph.montant)}`,5));
      doc.setTextColor(0,0,0);
    }
    line();
  });
  const totalCor=itemsCor.reduce((s,i)=>s+i.cout_ht,0);
  sp(2);p(`Total programme CoR : ${fmt(Math.round(totalCor))} HT`);

  // Section 4 : Plan de financement — périmètre du SEUL contrat présenté
  // (auparavant : plan communal global, autres contrats et virement compris,
  // en contradiction avec la section 3).
  newPage();
  h1(`4. Plan de financement des opérations — ${contrat?.nom||"CoR"}`);
  const coutHT=itemsCor.reduce((s,i)=>s+i.cout_ht,0);
  const coutTTC=itemsCor.reduce((s,i)=>s+i.cout_ht*(1+itemTva(i)),0);
  const subvTot=itemsCor.reduce((s,i)=>s+subvItem(i),0);
  const fctvaTot=itemsCor.reduce((s,i)=>s+fctvaItem(i),0);
  kv("Coût des opérations HT",fmt(Math.round(coutHT)));
  kv("Coût des opérations TTC",fmt(Math.round(coutTTC)));
  kv(`Subvention ${contrat?.nom||"CoR"} (Région + Département)`,fmt(Math.round(subvTot)));
  kv("FCTVA estimé",fmt(Math.round(fctvaTot)));
  kv("Reste à charge de la commune (TTC)",fmt(Math.round(coutTTC-subvTot-fctvaTot)));
  if(contrat&&coutHT>contrat.plafond)p(`Assiette supérieure au plafond de ${fmt(contrat.plafond)} HT : subvention écrêtée.`);
  sp(3);h2("Calendrier des dépenses (HT)");
  const parAn={};itemsCor.forEach(i=>{parAn[i.annee_depense]=(parAn[i.annee_depense]||0)+i.cout_ht;});
  Object.keys(parAn).sort().forEach(a=>kv(String(a),fmt(Math.round(parAn[a]))));

  // Section 5 : Annexes
  newPage();
  h1("5. Annexes — Pièces à joindre manuellement");
  ["Délibération du Conseil Municipal","Plans de localisation par opération",
   "Dossier photographique (état actuel de chaque site)",
   "Devis quantitatifs par lot et par opération",
   "Plans architecturaux (niveau APS minimum)",
   "Avis DDFiP","Avis ABF (si applicable)"].forEach((s,i)=>{p(`${i+1}. ${s}`);});

  return doc;
}

function buildCourrierCCPL(contratId){
  contratId=contratId||getActiveDossierContratId();
  const contrat=state.contrats.find(c=>c.id===contratId)||state.contrats[0];
  const doc=nouveauPDF();
  const c=state.commune;
  const today=new Date().toLocaleDateString("fr-FR");
  const maire=`${c.maire?.prenom||""} ${c.maire?.nom||"Le Maire"}`.trim();
  const addr=[c.adresse_mairie?.voie,c.adresse_mairie?.cp,c.adresse_mairie?.ville].filter(Boolean).join(", ");
  let y=25;const m=25,pw=210,mw=pw-2*m;
  const pageBreak=(need=5)=>{if(y+need>282){doc.addPage();y=25;}};
  const put=(l,x)=>{pageBreak();doc.text(l,x??m,y);y+=5;};
  doc.setFontSize(11);doc.setFont(undefined,"bold");doc.text(`Mairie de ${c.nom}`,m,y);y+=6;
  doc.setFont(undefined,"normal");doc.setFontSize(10);
  if(addr){doc.text(addr,m,y);y+=5;}
  if(c.maire?.telephone){doc.text(`Tél : ${c.maire.telephone}`,m,y);y+=5;}
  if(c.maire?.courriel){doc.text(`Email : ${c.maire.courriel}`,m,y);y+=5;}
  doc.setFont(undefined,"bold");doc.text("Communauté de Communes du Pays de Limours (CCPL)",m+80,25);
  doc.setFont(undefined,"normal");doc.text(`${c.nom}, le ${today}`,m+80,38);
  y=Math.max(y+10,55);
  doc.setFont(undefined,"bold");
  const obj=doc.splitTextToSize(`Objet : Information — Candidature au ${contrat?.nom||"Contrat Rural"} Île-de-France / Essonne`,mw);
  doc.text(obj,m,y);y+=obj.length*5+8;
  doc.setFont(undefined,"normal");
  const corps=`Madame, Monsieur le Président,\n\nConformément aux dispositions réglementaires applicables aux Contrats Ruraux de la Région Île-de-France et du Département de l'Essonne, la commune de ${c.nom} a l'honneur de vous informer de sa candidature au ${contrat?.nom||"Contrat Rural"}.\n\nLe programme d'investissement envisagé porte sur les opérations suivantes :`;
  doc.splitTextToSize(corps,mw).forEach(l=>put(l));y+=3;
  const itemsCor=state.items.filter(i=>i.contrat_id===contratId&&i.actif!==false);
  itemsCor.forEach((it,idx)=>{
    const cv=getContrat(it.contrat_id);
    const line=`${idx+1}. ${it.item} — ${fmt(it.cout_ht)} HT (${cv?.nom||""}, ${it.annee_depense})`;
    doc.splitTextToSize(line,mw-8).forEach(l=>put(l,m+5));
  });
  const total=itemsCor.reduce((s,i)=>s+i.cout_ht,0);
  y+=3;pageBreak(10);doc.setFont(undefined,"bold");doc.text(`Montant total : ${fmt(Math.round(total))} HT`,m,y);y+=8;doc.setFont(undefined,"normal");
  const fin="Nous restons à votre disposition pour tout renseignement complémentaire.\n\nVeuillez agréer, Madame, Monsieur le Président, l'expression de nos salutations distinguées.";
  doc.splitTextToSize(fin,mw).forEach(l=>put(l));
  y+=12;pageBreak(10);doc.text(maire,m,y);
  return doc;
}

function buildCourrierDDFiP(contratId){
  contratId=contratId||getActiveDossierContratId();
  const contrat=state.contrats.find(c=>c.id===contratId)||state.contrats[0];
  const doc=nouveauPDF();
  const c=state.commune;
  const today=new Date().toLocaleDateString("fr-FR");
  const maire=`${c.maire?.prenom||""} ${c.maire?.nom||"Le Maire"}`.trim();
  const addr=[c.adresse_mairie?.voie,c.adresse_mairie?.cp,c.adresse_mairie?.ville].filter(Boolean).join(", ");
  let y=25;const m=25,pw=210,mw=pw-2*m;
  const pageBreak=(need=5)=>{if(y+need>282){doc.addPage();y=25;}};
  const put=(l,x)=>{pageBreak();doc.text(l,x??m,y);y+=5;};
  doc.setFontSize(11);doc.setFont(undefined,"bold");doc.text(`Mairie de ${c.nom}`,m,y);y+=6;
  doc.setFont(undefined,"normal");doc.setFontSize(10);
  if(addr){doc.text(addr,m,y);y+=5;}
  doc.setFont(undefined,"bold");doc.text("Direction Départementale des Finances Publiques",m+80,25);
  doc.setFont(undefined,"normal");doc.text("de l'Essonne (DDFiP 91)",m+80,31);
  doc.text(`${c.nom}, le ${today}`,m+80,38);
  y=Math.max(y+10,55);
  doc.setFont(undefined,"bold");
  const obj=doc.splitTextToSize("Objet : Demande d'avis — opérations subventionnées au titre du Contrat Rural",mw);
  doc.text(obj,m,y);y+=obj.length*5+8;doc.setFont(undefined,"normal");
  const corps=`Madame, Monsieur le Directeur,\n\nLa commune de ${c.nom} envisage de présenter un dossier de candidature au ${contrat?.nom||"Contrat Rural"} auprès de la Région Île-de-France et du Département de l'Essonne.\n\nConformément à la réglementation en vigueur, nous sollicitons votre avis sur les opérations suivantes :`;
  doc.splitTextToSize(corps,mw).forEach(l=>put(l));y+=3;
  const itemsCor=state.items.filter(i=>i.contrat_id===contratId&&i.actif!==false);
  itemsCor.forEach((it,idx)=>{
    const cv=getContrat(it.contrat_id);
    pageBreak(12); // garder les 2 lignes de l'opération sur la même page
    [`${idx+1}. ${it.categorie} — ${it.item} : ${fmt(it.cout_ht)} HT`,
     `   Subvention CoR sollicitée : ${fmt(Math.round(subvItem(it)))} (${cv?.nom||""})`
    ].forEach(line=>{doc.splitTextToSize(line,mw).forEach(l=>put(l));});
    y+=2;
  });
  y+=3;
  const fin="Nous tenons à votre disposition tout document complémentaire nécessaire à l'instruction de cette demande.\n\nVeuillez agréer, Madame, Monsieur le Directeur, l'expression de nos salutations distinguées.";
  doc.splitTextToSize(fin,mw).forEach(l=>put(l));
  y+=12;pageBreak(10);doc.text(maire,m,y);
  return doc;
}

function genererDossierPDF(){
  const {jsPDF}=window.jspdf;
  if(!jsPDF){alert("jsPDF non disponible. Vérifiez votre connexion internet.");return;}
  const cid=getActiveDossierContratId();
  const contrat=state.contrats.find(c=>c.id===cid);
  const c=state.commune;
  const nom=slugify(c.nom);
  const corSlug=slugify(contrat?.nom||"cor");
  buildDossierPDF(cid).save(`dossier_${corSlug}_${nom}_${new Date().toISOString().slice(0,10)}.pdf`);
}

// Un bouton par courrier : un second téléchargement lancé par minuterie (hors clic)
// pouvait être bloqué par le navigateur sans aucun message.
function genererCourrier(dest){
  if(!window.jspdf||!window.jspdf.jsPDF){alert("jsPDF non disponible.");return;}
  const cid=getActiveDossierContratId();
  const contrat=state.contrats.find(c=>c.id===cid);
  const c=state.commune;const nom=slugify(c.nom);const d=new Date().toISOString().slice(0,10);
  const corSlug=slugify(contrat?.nom||"cor");
  const doc=dest==='DDFiP'?buildCourrierDDFiP(cid):buildCourrierCCPL(cid);
  doc.save(`courrier_${dest}_${corSlug}_${nom}_${d}.pdf`);
}

async function exporterZIP(){
  const {jsPDF}=window.jspdf;
  if(!jsPDF||!window.JSZip){alert("jsPDF ou JSZip non disponible. Vérifiez votre connexion.");return;}
  const cid=getActiveDossierContratId();
  const contrat=state.contrats.find(c=>c.id===cid);
  const zip=new JSZip();
  const c=state.commune;const nom=slugify(c.nom);const d=new Date().toISOString().slice(0,10);
  const corSlug=slugify(contrat?.nom||"cor");
  zip.file(`dossier_${corSlug}_${nom}_${d}.pdf`,buildDossierPDF(cid).output("arraybuffer"));
  zip.file(`courrier_CCPL_${corSlug}_${nom}_${d}.pdf`,buildCourrierCCPL(cid).output("arraybuffer"));
  zip.file(`courrier_DDFiP_${corSlug}_${nom}_${d}.pdf`,buildCourrierDDFiP(cid).output("arraybuffer"));
  const itemsCor=state.items.filter(i=>i.contrat_id===cid&&i.actif!==false);
  const readme=[
    `DOSSIER DE CANDIDATURE — ${(contrat?.nom||"CONTRAT RURAL").toUpperCase()}`,
    `Commune de ${c.nom} (${c.code_postal})`,
    `Période : ${contrat?.annee_debut||""}–${contrat?.annee_fin||""}`,
    `Généré le ${new Date().toLocaleDateString("fr-FR")}`,``,
    `DOCUMENTS INCLUS :`,
    `  1. dossier_${corSlug}_${nom}_${d}.pdf — Dossier complet`,
    `  2. courrier_CCPL_${corSlug}_${nom}_${d}.pdf — Courrier CCPL`,
    `  3. courrier_DDFiP_${corSlug}_${nom}_${d}.pdf — Demande d'avis DDFiP`,``,
    `PIÈCES À JOINDRE MANUELLEMENT :`,
    `  - Délibération du Conseil Municipal`,`  - Plans de localisation par opération`,
    `  - Dossier photographique`,`  - Devis quantitatifs par lot`,
    `  - Plans architecturaux (APS minimum)`,`  - Avis DDFiP (après réception)`,
    `  - Avis ABF (si opérations en zone protégée)`,``,
    `OPÉRATIONS DU PROGRAMME (${contrat?.nom||"CoR"}) :`,
    ...itemsCor.map((it,idx)=>`  ${idx+1}. ${it.item} — ${it.cout_ht.toLocaleString("fr-FR")} € HT (${it.annee_depense})`),``,
    `Total : ${itemsCor.reduce((s,i)=>s+i.cout_ht,0).toLocaleString("fr-FR")} € HT`
  ].join("\n");
  zip.file("README.txt",readme);
  // Inclure les photos et devis uploadés
  const allFiles=[...new Set(itemsCor.flatMap(it=>[...(it.photos||[]),...(it.devis||[])]))];
  const piecesManquantes=[];
  if(allFiles.length){
    const piecesFolder=zip.folder("pièces_jointes");
    await Promise.all(allFiles.map(async name=>{
      try{
        const r=await fetch(`api/file.php?name=${encodeURIComponent(name)}`,{credentials:'include'});
        if(r.ok)piecesFolder.file(name,await r.arrayBuffer());
        else piecesManquantes.push(name);
      }catch{piecesManquantes.push(name);}
    }));
  }
  if(piecesManquantes.length){
    alert(`⚠ ${piecesManquantes.length} pièce(s) jointe(s) introuvable(s) sur le serveur — NON incluses dans le ZIP :\n\n${piecesManquantes.join("\n")}`);
  }
  const blob=await zip.generateAsync({type:"blob"});
  triggerDownload(URL.createObjectURL(blob),`dossier_${corSlug}_${nom}_${d}.zip`);
}

/* ---- Init ---- */
function renderAll(){
  renderKPIs();renderItemsTab();renderPlanTab();renderEmpruntsTab();
  if(document.getElementById("tab-charts").classList.contains("active"))renderChartsTab();
  if(document.getElementById("tab-contrats").classList.contains("active"))renderContratsTab();
  if(document.getElementById("tab-commune").classList.contains("active"))renderCommuneTab();
  if(document.getElementById("tab-dossier").classList.contains("active"))renderDossierTab();
}
if(!window.location.hash.includes('test')){
  // Accès réservé aux comptes connectés sur le portail — sans session /apps/
  // valide, api/state.php répond 401 sur tout de toute façon ; on redirige
  // d'abord vers le hub plutôt que de laisser l'app charger à vide.
  fetch('/apps/portail/api/portail.php?action=me',{credentials:'include'})
    .then(r=>{if(!r.ok)throw new Error('HTTP '+r.status);return r.json();})
    .then(meData=>{
      if(!meData.compte){
        location.href='/apps/index.html?retour='+encodeURIComponent(location.pathname);
        return;
      }
      CSRF_TOKEN=meData.csrf_token;
      Promise.all([loadState(),chargerTauxFctva()]).then(()=>{
        renderAll();
        updateUserSelectorLabel();
        // Modales : clic sur le fond ferme — sauf la modale "locked" (sélecteur de version au démarrage)
        document.querySelectorAll(".modal-overlay").forEach(o=>o.addEventListener("click",e=>{
          if(e.target!==o)return;
          if(o.id==="modal-user-picker" && !state.ui.userName)return; // bloquée tant qu'aucune version choisie
          o.classList.remove("open");
        }));
        // Si aucune version choisie → ouvre la modale en mode "initial" (non fermable)
        if(!state.ui.userName){
          openUserPicker(true);
        }
      });
    })
    .catch(err=>{
      // Portail injoignable : on n'affiche ni n'enregistre rien (sinon données d'exemple modifiables).
      console.warn('Portail injoignable:',err);
      document.body.classList.add("app-locked");
      const el=document.getElementById("sync-banner");
      if(el){el.className='sync-banner grave';el.innerHTML='<strong>Connexion au portail impossible :</strong> rien n\'est affiché ni enregistré. <button type="button" onclick="location.reload()">Recharger la page</button>';el.hidden=false;}
    });
}
</script>
</body>
</html>
