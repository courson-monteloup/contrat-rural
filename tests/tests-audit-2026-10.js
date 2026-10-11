/* ===================================================================
 * Régressions des constats de l'audit du 11/10/2026 (hors sauvegarde et PDF,
 * couverts par tests-sauvegarde.js et tests-pdf.js). Le n° renvoie au rapport.
 * =================================================================== */

suite("Audit 2026-10 — calculs, interface, échappement", () => {

  test("[n°21] acompte sans année : versé avec le solde, Σ versements = subvention", () => {
    const app = getApp();
    const s = Fixtures.simpleCor();
    s.items = [mkItem({ id:'a1', cout_ht:100000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028',
                        acompte_pct:30, annee_acompte:null })];
    setState(s);
    const it = app.state.items[0];
    const total = app.subvVersements(it).reduce((x, v) => x + v.montant, 0);
    assertNear(total, app.subvItem(it), 0.01, "Aucun montant perdu");
    assertNear(total, 70000, 0.01, "70 % de 100 000");
  });

  test("[n°25] migrateState : une pièce jointe ancienne n'est pas recopiée sur les autres items", () => {
    const app = getApp();
    const m = app.migrateState({ parametres:{}, items:[
      { id:'a', pieces_jointes:['photo_a.jpg','devis_a.pdf'] }, { id:'b' }, { id:'c' } ] });
    assertDeepEq(m.items[1].photos, [], "Item b sans photo");
    assertDeepEq(m.items[2].devis, [], "Item c sans devis");
    assertDeepEq(app.DEFAULT_ITEM_FIELDS ? app.DEFAULT_ITEM_FIELDS.photos : [], [], "Valeurs par défaut intactes");
  });

  test("[n°10] migrateState : identifiants et couleurs dangereux neutralisés", () => {
    const app = getApp();
    const m = app.migrateState({ parametres:{},
      contrats:[{ id:"x');alert(1);//", nom:'CoR', couleur:'red" onmouseover="alert(1)', annee_debut:2026, annee_fin:2031, plafond:500000, taux:0.7 }],
      items:[{ id:"y');alert(2);//", contrat_id:"x');alert(1);//", cout_ht:1000, annee_depense:2027 }] });
    assert(/^[A-Za-z0-9_-]+$/.test(m.contrats[0].id), "Identifiant de contrat régénéré");
    assert(/^#[0-9a-fA-F]{3,8}$/.test(m.contrats[0].couleur), "Couleur remplacée");
    assert(/^[A-Za-z0-9_-]+$/.test(m.items[0].id), "Identifiant d'item régénéré");
    assertEq(m.items[0].contrat_id, m.contrats[0].id, "L'item reste rattaché au contrat renommé");
  });

  test("[n°10] migrateState : identifiants valides conservés", () => {
    const app = getApp();
    const m = app.migrateState({ parametres:{},
      contrats:[{ id:'cor1', nom:'CoR 1', couleur:'#2e7d32', annee_debut:2026, annee_fin:2031, plafond:500000, taux:0.7 }],
      items:[{ id:'ia9r4sk', contrat_id:'cor1', cout_ht:1000, annee_depense:2027 }] });
    assertEq(m.contrats[0].id, 'cor1', "cor1 inchangé");
    assertEq(m.items[0].id, 'ia9r4sk', "id d'item inchangé");
  });

  test("[n°8] nom de contrat échappé dans l'aperçu de subvention", () => {
    const app = getApp();
    const s = Fixtures.simpleCor();
    s.contrats[0].nom = '<img src=x onerror=window.__xss8=1>';
    setState(s);
    app.openItemModal('i1');
    try {
      const html = app.document.getElementById('subv-preview').innerHTML;
      assert(!html.includes('<img'), "Pas de balise injectée");
      assert(html.includes('&lt;img'), "Nom affiché échappé");
      assertEq(app.__xss8, undefined, "Aucun script exécuté");
    } finally { app.closeModal('modal-item'); }
  });

  test("[n°9] dates d'échéancier avec guillemets : ni injection ni troncature", () => {
    const app = getApp();
    setState(Fixtures.simpleCor());
    app.openItemModal('i1');
    try {
      app.renderEcheancierTable([{ label:'Études', debut:'03/2027 "prévisionnel"', fin:'"><b id=inj9>x</b>', montant:100 }]);
      const inputs = app.document.querySelectorAll('#echeancier-tbody input[type=text]');
      assertEq(inputs[0].value, '03/2027 "prévisionnel"', "Texte intégral conservé");
      assertEq(app.document.getElementById('inj9'), null, "Aucun HTML injecté");
    } finally { app.closeModal('modal-item'); }
  });

  test("[n°27] alerte d'écart recalculée à l'ouverture d'une autre fiche", () => {
    const app = getApp();
    const s = Fixtures.simpleCor();
    s.items[0].echeancier_phases = [{ label:'Travaux', debut:'', fin:'', montant:1000 }];  // 1 000 ≠ 30 000
    setState(s);
    app.openItemModal('i1');
    const warn = app.document.getElementById('echeancier-warn');
    assertEq(warn.style.display, 'block', "Écart signalé dès l'ouverture");
    app.closeModal('modal-item');
    app.openItemModal('i2');   // aucune phase
    try { assertEq(warn.style.display, 'none', "L'alerte de la fiche précédente disparaît"); }
    finally { app.closeModal('modal-item'); }
  });

  test("[n°17] TVA : champ vide si l'item suit le taux par défaut", () => {
    const app = getApp();
    setState(Fixtures.simpleCor());
    app.openItemModal('i1');
    try { assertEq(app.document.getElementById('f-taux-tva').value, '', "Pas de taux pré-rempli (sinon figé à l'enregistrement)"); }
    finally { app.closeModal('modal-item'); }
  });

  test("[n°19] coût HT négatif refusé", () => {
    const app = getApp();
    setState(Fixtures.simpleCor());
    const origAlert = app.alert; let alerts = 0; app.alert = () => { alerts++; };
    const origSave = app.saveToServer; app.saveToServer = async () => true;
    app.openItemModal('i1');
    try {
      app.document.getElementById('f-cout').value = '-100000';
      app.saveItem();
      assertEq(app.state.items.find(i => i.id === 'i1').cout_ht, 30000, "Coût inchangé");
      assertEq(alerts, 1, "Message à l'utilisateur");
    } finally { app.alert = origAlert; app.saveToServer = origSave; app.closeModal('modal-item'); }
  });

  test("[n°26] avis ABF : seuls les items du contrat comptent", () => {
    const app = getApp();
    setState(Fixtures.dossierCor({ dateDeliberation:'2026-03-15' }));
    app.state.items.push(mkItem({ id:'abf2', cout_ht:1000, contrat_id:null, contexte_abf:true }));
    const abf = app.calcChecklist('cor1').find(i => i.piece.includes('ABF'));
    assertEq(abf.statut, 'ok', "Item hors contrat en zone ABF : non applicable au CoR 1");
  });

  test("[n°30] dossier technique : le devis manquant est listé", () => {
    const app = getApp();
    setState(Fixtures.dossierCor({ dateDeliberation:'2026-03-15' }));
    const it = app.state.items.find(i => i.contrat_id === 'cor1');
    it.devis = [];
    const ligne = app.calcChecklist('cor1').find(i => i.piece === `Dossier technique : ${it.item}`);
    assert(ligne.statut !== 'ok', "Incomplet sans devis");
    assert(ligne.manquants.includes('devis'), "« devis » figure dans les manquants");
  });

  test("[n°16] onglet Contrats : dépassement affiché comme tel", () => {
    const app = getApp();
    const s = Fixtures.simpleCor();
    s.items = [mkItem({ id:'big', cout_ht:700000, contrat_id:'cor1' })];
    setState(s);
    app.renderContratsTab();
    const html = app.document.getElementById('tab-contrats').innerHTML;
    assert(html.includes('140%'), "Taux réel affiché");
    assert(html.includes('Dépassement'), "Libellé « Dépassement »");
  });
});
