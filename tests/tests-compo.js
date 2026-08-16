/* ===================================================================
 * Tests calcCompo — camembert "Composition du financement total"
 * Filtres période / catégorie / sources + tranche Fonds propres.
 * Verrouille aussi l'alignement sur calcPlan (FCTVA N+1 et emprunts
 * hors fenêtre 2026-2033 ne doivent JAMAIS être comptés).
 * =================================================================== */

suite("Composition du financement (calcCompo)", () => {

  // Helper : valeur d'une part par sa clé
  function part(res, key){
    const p = res.parts.find(x => x.key === key);
    return p ? p.value : undefined;
  }
  function somme(res, sources){
    return res.parts
      .filter(p => !sources || sources[p.key] !== false)
      .reduce((s,p) => s + p.value, 0);
  }

  test("Sans filtre : la somme des parts égale les dépenses TTC", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({});
    // 100 000 HT × 1,20 = 120 000 TTC
    assertNear(res.depensesTTC, 120000, 0.5, "3 items à 100k HT, TVA 20%");
    assertNear(somme(res), res.depensesTTC, 0.5,
      "subventions + FCTVA + emprunts + autofin + fonds propres = coût TTC");
  });

  test("Fonds propres = reste à charge après toutes les recettes", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({});
    // Subv = 100000 × 0,70 = 70000 (versée 2028) ; FCTVA = 120000 × 0,16404 = 19684,80 (versé 2028)
    assertNear(part(res,'subv:cor1'), 70000, 0.5, "70% de 100k");
    assertNear(part(res,'fctva'), 19684.8, 0.5, "16,404% du TTC");
    assertNear(part(res,'fonds'), 120000 - 70000 - 19684.8, 0.5, "reste à charge");
  });

  test("Période restreinte : une subvention encaissée hors période sort du camembert", () => {
    setState(Fixtures.simpleCor());   // dépense 2027, subvention 2028
    const res = getApp().calcCompo({anneeDebut:2026, anneeFin:2027});
    assertNear(part(res,'subv:cor1'), 0, 0.5, "subvention 2028 hors période 2026-2027");
    assertNear(part(res,'fctva'), 0, 0.5, "FCTVA versé en 2028, hors période");
    assertNear(res.depensesTTC, 120000, 0.5, "la dépense 2027 reste dans la période");
    assertNear(part(res,'fonds'), 120000, 0.5, "tout reste à charge sur la période");
  });

  test("Période restreinte : la dépense hors période sort aussi du total", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({anneeDebut:2029, anneeFin:2033});
    assertNear(res.depensesTTC, 0, 0.5, "dépense 2027 hors 2029-2033");
    assertNear(somme(res), 0, 0.5, "rien à afficher");
  });

  test("Bornes inversées : la période est normalisée, pas vidée", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({anneeDebut:2033, anneeFin:2026});
    assertEq(res.anneeDebut, 2026, "bornes remises dans l'ordre");
    assertEq(res.anneeFin, 2033, "bornes remises dans l'ordre");
    assertNear(res.depensesTTC, 120000, 0.5, "périmètre complet malgré l'inversion");
  });

  test("[Régression] FCTVA d'une dépense 2033 (versé 2034) exclu — aligné sur calcPlan", () => {
    setState(Fixtures.fctva2033());
    const res = getApp().calcCompo({});
    // L'ancien camembert sommait tous les fctvaItem sans borne → comptait ce versement 2034
    assertNear(part(res,'fctva'), 0, 0.5, "versement 2034 hors fenêtre ANNEES");
    // Contrôle croisé : calcPlan ne le compte pas non plus
    const pl = getApp().calcPlan();
    const totalFctvaPlan = ANNEES_TEST.reduce((s,a) => s + pl[a].fctva, 0);
    assertNear(totalFctvaPlan, 0, 0.5, "calcPlan ne compte pas non plus le FCTVA 2034");
  });

  test("[Régression] Emprunt souscrit hors fenêtre exclu — aligné sur calcPlan", () => {
    const st = Fixtures.simpleCor();
    st.emprunts = [
      mkEmprunt({id:'e1', montant:120000, annee_souscription:2028}),
      mkEmprunt({id:'e2', montant:999000, annee_souscription:2035})  // hors ANNEES
    ];
    setState(st);
    const res = getApp().calcCompo({});
    assertNear(part(res,'emprunts'), 120000, 0.5, "seul l'emprunt 2028 est compté");
  });

  test("Emprunt hors de la période retenue exclu", () => {
    const st = Fixtures.simpleCor();
    st.emprunts = [mkEmprunt({id:'e1', montant:120000, annee_souscription:2030})];
    setState(st);
    assertNear(part(getApp().calcCompo({anneeDebut:2026, anneeFin:2029}), 'emprunts'), 0, 0.5,
      "souscrit en 2030, hors 2026-2029");
    assertNear(part(getApp().calcCompo({anneeDebut:2030, anneeFin:2033}), 'emprunts'), 120000, 0.5,
      "compté sur 2030-2033");
  });

  test("Autofinancement = virements de la seule période", () => {
    const st = Fixtures.simpleCor();
    st.virement_fonctionnement[2026] = 10000;
    st.virement_fonctionnement[2031] = 25000;
    setState(st);
    assertNear(part(getApp().calcCompo({}), 'autofin'), 35000, 0.5, "les deux virements");
    assertNear(part(getApp().calcCompo({anneeDebut:2026, anneeFin:2029}), 'autofin'), 10000, 0.5,
      "seul le virement 2026");
  });

  test("Filtre catégorie : dépenses, subventions et FCTVA limités à la catégorie", () => {
    const st = Fixtures.simpleCor();
    st.categories = ["Routes","École bâtiment"];
    st.items = [
      mkItem({id:'i1', categorie:'Routes',          cout_ht:100000, contrat_id:'cor1',
              annee_depense:2027, annee_subvention_cor:'2028'}),
      mkItem({id:'i2', categorie:'École bâtiment',  cout_ht:50000,  contrat_id:'cor1',
              annee_depense:2027, annee_subvention_cor:'2028'})
    ];
    setState(st);
    const res = getApp().calcCompo({categorie:'Routes'});
    assertNear(res.depensesTTC, 120000, 0.5, "seul l'item Routes (100k HT × 1,20)");
    assertNear(part(res,'subv:cor1'), 70000, 0.5, "70% de 100k — la subvention de l'école est exclue");
    assertNear(part(res,'fctva'), 120000*0.16404, 0.5, "FCTVA de l'item Routes seulement");
  });

  test("Filtre catégorie : l'assiette du contrat reste globale (l'écrêtage ne change pas)", () => {
    const st = Fixtures.plafondDepasse();   // 620k HT pour un plafond 500k
    st.categories = ["Routes","Mairie divers"];
    st.items[0].categorie = 'Mairie divers';
    setState(st);
    const res = getApp().calcCompo({categorie:'Mairie divers'});
    // subvItem proratise sur l'assiette du contrat entier : 200000 × (500/620) × 0,70
    assertNear(part(res,'subv:cor1'), 200000*(500000/620000)*0.70, 1,
      "le prorata de plafond reste calculé sur l'assiette du contrat, pas sur la catégorie");
  });

  test("Décocher une source la bascule dans les fonds propres", () => {
    const st = Fixtures.simpleCor();
    st.emprunts = [mkEmprunt({id:'e1', montant:30000, annee_souscription:2027})];
    setState(st);
    const avec  = getApp().calcCompo({});
    const sans  = getApp().calcCompo({sources:{emprunts:false}});
    assertNear(part(avec,'emprunts'), 30000, 0.5, "emprunt compté quand coché");
    assertNear(part(sans,'fonds') - part(avec,'fonds'), 30000, 0.5,
      "décoché : le montant passe intégralement au reste à charge");
    assertNear(part(sans,'emprunts'), 30000, 0.5,
      "la valeur brute reste calculée (c'est le rendu qui masque la part)");
  });

  test("Toutes sources décochées : fonds propres = totalité des dépenses", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({sources:{'subv:cor1':false, fctva:false, emprunts:false, autofin:false}});
    assertNear(part(res,'fonds'), 120000, 0.5, "100% sur fonds propres");
    assertNear(res.recettes, 0, 0.5, "aucune recette retenue");
  });

  test("Sur-financement : fonds propres = 0 et excedent > 0, jamais de part négative", () => {
    const st = Fixtures.simpleCor();
    st.emprunts = [mkEmprunt({id:'e1', montant:500000, annee_souscription:2027})];
    setState(st);
    const res = getApp().calcCompo({});
    assertEq(part(res,'fonds'), 0, "pas de part négative dans un doughnut");
    assert(res.excedent > 0, "l'excédent est signalé");
    assertNear(res.excedent, res.recettes - res.depensesTTC, 0.5, "excedent = recettes − dépenses");
    assert(res.parts.every(p => p.value >= 0), "aucune part négative");
  });

  test("Items inactifs exclus de toutes les parts", () => {
    const st = Fixtures.simpleCor();
    st.items[0].actif = false;   // 30k HT désactivé
    setState(st);
    const res = getApp().calcCompo({});
    assertNear(res.depensesTTC, 70000*1.20, 0.5, "seuls les 70k HT actifs");
    // Assiette du contrat = 70k → subvention 49k
    assertNear(part(res,'subv:cor1'), 49000, 0.5, "70% de 70k");
    assertNear(part(res,'fctva'), 70000*1.20*0.16404, 0.5, "FCTVA des seuls items actifs");
  });

  test("Multi-contrats : une part de subvention par contrat", () => {
    setState(Fixtures.multiContrat());
    const res = getApp().calcCompo({});
    assertNear(part(res,'subv:cor1'), 300000*0.70, 0.5, "CoR1 : 300k HT × 70%");
    assertNear(part(res,'subv:cor2'), 80000*0.50,  0.5, "CoR2 : 80k HT × 50%");
    assertNear(somme(res), res.depensesTTC, 0.5, "l'ensemble totalise toujours les dépenses");
  });

  test("Acompte et solde sur deux exercices : chacun dans sa période", () => {
    setState(Fixtures.acompte());   // 100k HT, acompte 30% en 2027, solde en 2029
    const subvTotale = 100000*0.70;
    assertNear(part(getApp().calcCompo({anneeDebut:2027, anneeFin:2027}), 'subv:cor1'),
      subvTotale*0.30, 0.5, "seul l'acompte 2027");
    assertNear(part(getApp().calcCompo({anneeDebut:2029, anneeFin:2029}), 'subv:cor1'),
      subvTotale*0.70, 0.5, "seul le solde 2029");
    assertNear(part(getApp().calcCompo({}), 'subv:cor1'),
      subvTotale, 0.5, "acompte + solde sur la période complète");
  });

});

suite("subvVersements — source unique calcPlan / calcCompo", () => {

  test("Acompte + solde renvoyés avec leur année d'encaissement", () => {
    setState(Fixtures.acompte());
    const v = getApp().subvVersements(getApp().state.items[0]);
    assertEq(v.length, 2, "deux versements");
    assertEq(v[0].annee, 2027, "acompte en 2027");
    assertNear(v[0].montant, 70000*0.30, 0.5, "30% de la subvention");
    assertEq(v[1].annee, 2029, "solde en 2029");
    assertNear(v[1].montant, 70000*0.70, 0.5, "solde");
  });

  test("Repli N+1 quand annee_subvention_cor est absente", () => {
    const st = Fixtures.simpleCor();
    st.items = [mkItem({id:'i1', cout_ht:100000, contrat_id:'cor1',
                        annee_depense:2027, annee_subvention_cor:null})];
    setState(st);
    const v = getApp().subvVersements(getApp().state.items[0]);
    assertEq(v.length, 1, "un seul versement");
    assertEq(v[0].annee, 2028, "défaut N+1");
  });

  test("Item sans contrat ou inactif : aucun versement", () => {
    const st = Fixtures.simpleCor();
    st.items = [
      mkItem({id:'i1', cout_ht:100000, contrat_id:null, annee_depense:2027}),
      mkItem({id:'i2', cout_ht:100000, contrat_id:'cor1', annee_depense:2027, actif:false})
    ];
    setState(st);
    assertEq(getApp().subvVersements(getApp().state.items[0]).length, 0, "hors contrat");
    assertEq(getApp().subvVersements(getApp().state.items[1]).length, 0, "inactif");
  });

  test("Le total des versements égale la subvention totale du plan", () => {
    setState(Fixtures.multiContrat());
    const app = getApp();
    const totalVersements = app.state.items
      .flatMap(i => app.subvVersements(i))
      .reduce((s,v) => s + v.montant, 0);
    const pl = app.calcPlan();
    const totalPlan = ANNEES_TEST.reduce((s,a) => s + pl[a].subv, 0);
    assertNear(totalVersements, totalPlan, 0.5,
      "calcPlan consomme bien subvVersements — aucune divergence possible");
  });

});
