/* ===================================================================
 * Tests de non-régression — revue de code 2026-07
 * Bugs corrigés : troncature des emprunts souscrits en cours d'année,
 * courriers PDF sans pagination, injections HTML (XSS), libellés de
 * fichiers uploadés, subvention sans année, engagements par contrat.
 * =================================================================== */

suite("Revue 2026-07 — Emprunts souscrits en cours d'année", () => {

  test("souscription en cours d'année : une année civile de remboursement en plus", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:120000, annee_souscription:2026, mois_souscription:8,
                           duree_ans:3, taux:3.5, type:'annuites_constantes', differe_ans:0});
    // 3 annuités démarrées en août 2026 → paiements étalés jusqu'en 2029
    assert(getApp().annuiteAn(emp, 2029) > 0,
      "La fraction restante de la dernière annuité doit tomber en 2029");
    assertEq(getApp().annuiteAn(emp, 2030), 0, "Plus rien après 2029");
  });

  test("échéancier annuités constantes (mois 8) : le capital est intégralement amorti", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:120000, annee_souscription:2026, mois_souscription:8,
                           duree_ans:3, taux:3.5, type:'annuites_constantes', differe_ans:0});
    const rows = getApp().echeancier(emp);
    const totalAmort = rows.reduce((s,r)=>s+r.amort, 0);
    assertNear(totalAmort, 120000, 1200,
      "La somme des amortissements doit rembourser les 120 000 € empruntés");
  });

  test("échéancier annuités constantes (mois 8) : capital restant final = 0", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:120000, annee_souscription:2026, mois_souscription:8,
                           duree_ans:3, taux:3.5, type:'annuites_constantes', differe_ans:0});
    const rows = getApp().echeancier(emp);
    assertNear(rows[rows.length-1].capFin, 0, 500,
      "En fin d'échéancier le capital restant dû doit être nul");
  });

  test("amortissement constant (mois 8) : annuiteAn (plan) = échéancier (affichage) en année 2", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:120000, annee_souscription:2026, mois_souscription:8,
                           duree_ans:3, taux:3.5, type:'amort_constant', differe_ans:0});
    const plan2027 = getApp().annuiteAn(emp, 2027);
    const ech2027 = getApp().echeancier(emp).find(r=>r.an===2027).ann;
    assertNear(plan2027, ech2027, 1,
      "Le plan de financement et l'échéancier affiché doivent donner la même annuité 2027");
  });

  test("mois 1 (référence, doit passer) : capital intégralement amorti", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:120000, annee_souscription:2026, mois_souscription:1,
                           duree_ans:3, taux:3.5, type:'annuites_constantes', differe_ans:0});
    const rows = getApp().echeancier(emp);
    const totalAmort = rows.reduce((s,r)=>s+r.amort, 0);
    assertNear(totalAmort, 120000, 600, "Référence mois=1 : pas de troncature");
  });
});

suite("Revue 2026-07 — Courriers PDF avec pagination", () => {

  function maxYof(builderName, nbItems){
    const w = getApp();
    const items = Array.from({length:nbItems}, (_,k)=>mkItem({
      id:'bx'+k, item:'Opération de voirie numéro '+(k+1)+' rue des Tests',
      cout_ht:10000+k*137, contrat_id:'cor1',
      annee_depense:2027, annee_subvention_cor:'2028'
    }));
    const s = Fixtures.dossierCor({items});
    setState(s);
    const orig = w.jspdf.jsPDF;
    let maxY = 0;
    w.jspdf.jsPDF = function(opts){
      const d = new orig(opts);
      const t = d.text.bind(d);
      d.text = function(txt,x,y,o){
        if(typeof y === 'number') maxY = Math.max(maxY,y);
        return t(txt,x,y,o);
      };
      return d;
    };
    try { w[builderName]('cor1'); } finally { w.jspdf.jsPDF = orig; }
    return maxY;
  }

  test("courrier DDFiP avec 18 items (état par défaut) : tout le texte tient dans la page A4", () => {
    const maxY = maxYof('buildCourrierDDFiP', 18);
    assert(maxY <= 290,
      `Texte écrit jusqu'à y=${maxY.toFixed(0)}mm alors qu'une page A4 fait 297mm — contenu hors page, aucune addPage()`);
  });

  test("courrier CCPL avec 18 items : tout le texte tient dans la page A4", () => {
    const maxY = maxYof('buildCourrierCCPL', 18);
    assert(maxY <= 290,
      `Texte écrit jusqu'à y=${maxY.toFixed(0)}mm — contenu hors page`);
  });

  test("courrier CCPL avec 40 items : tout le texte tient dans la page (ou pagine)", () => {
    const maxY = maxYof('buildCourrierCCPL', 40);
    assert(maxY <= 290,
      `Texte écrit jusqu'à y=${maxY.toFixed(0)}mm — contenu hors page`);
  });
});

suite("Revue 2026-07 — Injection HTML (XSS) via noms non échappés", () => {

  test("nom de catégorie non échappé dans le Plan de financement", () => {
    const s = Fixtures.simpleCor();
    s.categories = ['<img id="bugxss-cat" src="x">'];
    s.items = [mkItem({id:'ix1', cout_ht:10000, categorie:'<img id="bugxss-cat" src="x">',
                       contrat_id:null, annee_depense:2027})];
    setState(s);
    const doc = getApp().document;
    getApp().renderPlanTab();
    const injected = doc.getElementById('bugxss-cat');
    if(injected) injected.remove();
    assert(!injected, "Le nom de catégorie est injecté tel quel dans le HTML du plan (pas de esc())");
  });

  test("nom de contrat non échappé dans les KPIs", () => {
    const s = Fixtures.simpleCor();
    s.contrats[0].nom = '<img id="bugxss-contrat" src="x">';
    setState(s);
    const doc = getApp().document;
    getApp().renderKPIs();
    const injected = doc.getElementById('bugxss-contrat');
    if(injected) injected.remove();
    assert(!injected, "Le nom de contrat est injecté tel quel dans le HTML des KPIs");
  });

  test("nom d'emprunt non échappé dans l'onglet Emprunts", () => {
    const s = Fixtures.empty();
    s.emprunts = [mkEmprunt({nom:'<img id="bugxss-emp" src="x">'})];
    setState(s);
    const doc = getApp().document;
    getApp().renderEmpruntsTab();
    const injected = doc.getElementById('bugxss-emp');
    if(injected) injected.remove();
    assert(!injected, "Le nom d'emprunt est injecté tel quel dans le HTML");
  });

  test("nom d'item non échappé dans la checklist Dossier CoR", () => {
    const s = Fixtures.dossierCor({items:[mkItem({
      id:'ixss', item:'<img id="bugxss-item" src="x">', cout_ht:10000,
      contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'})]});
    setState(s);
    const doc = getApp().document;
    getApp().renderDossierTab();
    const injected = doc.getElementById('bugxss-item');
    if(injected) injected.remove();
    assert(!injected, "Le nom d'item est injecté tel quel dans la checklist du dossier");
  });
});

suite("Revue 2026-07 — Engagements par contrat", () => {

  test("fallback : ancien format global (parametres.engagements) toujours lu", () => {
    const s = Fixtures.dossierCor({engagements:{duree_3ans:true, frais_fonctionnement:true,
      non_commencement:true, maintien_destination:true, mention_region:true}});
    // Les contrats du fixture n'ont pas de champ engagements → repli sur le global
    setState(s);
    const piece = getApp().calcChecklist('cor1').find(p=>p.piece.startsWith("Engagements"));
    assertEq(piece.statut, "ok",
      "Un fichier ancien format (engagements globaux) doit rester valide");
  });

  test("indépendance : les engagements de CoR 1 ne valident pas CoR 2", () => {
    const s = Fixtures.dossierCor({});
    s.contrats = [
      mkContrat({id:'cor1', nom:'CoR 1'}),
      mkContrat({id:'cor2', nom:'CoR 2', annee_debut:2030, annee_fin:2033})
    ];
    s.contrats[0].engagements = {duree_3ans:true, frais_fonctionnement:true,
      non_commencement:true, maintien_destination:true, mention_region:true};
    s.contrats[1].engagements = {};
    setState(s);
    const p1 = getApp().calcChecklist('cor1').find(p=>p.piece.startsWith("Engagements"));
    const p2 = getApp().calcChecklist('cor2').find(p=>p.piece.startsWith("Engagements"));
    assertEq(p1.statut, "ok", "CoR 1 : engagements cochés");
    assertEq(p2.statut, "ko", "CoR 2 : engagements propres, non cochés");
  });

  test("migration : un fichier ancien format seed les engagements de chaque contrat", () => {
    setState(Fixtures.empty());
    const old = Fixtures.dossierCor({engagements:{duree_3ans:true}});
    delete old.contrats[0].engagements;
    const migrated = getApp().migrateState(JSON.parse(JSON.stringify(old)));
    assertEq(migrated.contrats[0].engagements?.duree_3ans, true,
      "Les engagements globaux doivent être copiés dans chaque contrat");
  });
});

suite("Revue 2026-07 — Divers", () => {

  test("libellé des fichiers uploadés : le préfixe technique est retiré", () => {
    setState(Fixtures.empty());
    const doc = getApp().document;
    // Format réel produit par api/upload.php : itemId_fileType_hash8_nomOriginal
    getApp().renderAttachedFiles(['iab12cd_photos_1a2b3c4d_ma_photo.jpg'], 'f-photos-list');
    const label = doc.querySelector('#f-photos-list .fichier-name')?.textContent;
    doc.getElementById('f-photos-list').innerHTML = '';
    assertEq(label, 'ma_photo.jpg',
      "Le libellé affiché doit être le nom original sans préfixe technique");
  });

  test("cohérence KPI/plan : item CoR sans annee_subvention_cor", () => {
    const s = Fixtures.simpleCor();
    s.items = [mkItem({id:'i1', cout_ht:100000, contrat_id:'cor1',
                       annee_depense:2027, annee_subvention_cor:null})];
    setState(s);
    const w = getApp();
    const kpiSubv = w.calcCor().total.subvention;
    const pl = w.calcPlan();
    const planSubv = ANNEES_TEST.reduce((sum,a)=>sum+pl[a].subv, 0);
    assertNear(planSubv, kpiSubv, 1,
      "La subvention totale du plan doit égaler celle des KPIs (ou l'app doit signaler l'année manquante)");
  });
});
