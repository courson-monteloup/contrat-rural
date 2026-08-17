/* ===================================================================
 * Tests calcCompo — camembert "Financement des travaux : qui paie quoi"
 *
 * Invariant central :  Σ subventions + FCTVA + reste à charge = coût TTC
 * Le périmètre filtre les ITEMS (contrat, catégorie, année de dépense).
 * Emprunts et virement de fonctionnement n'y figurent volontairement pas.
 * =================================================================== */

suite("Financement des travaux (calcCompo)", () => {

  function part(res, key){
    const p = res.parts.find(x => x.key === key);
    return p ? p.value : undefined;
  }
  function somme(res){
    return res.parts.reduce((s,p) => s + p.value, 0);
  }

  test("Invariant : subventions + FCTVA + reste à charge = coût TTC", () => {
    setState(Fixtures.simpleCor());   // 100k HT, TVA 20%, CoR 70%
    const res = getApp().calcCompo({});
    assertNear(res.coutHT,  100000, 0.5, "3 items à 100k HT");
    assertNear(res.coutTTC, 120000, 0.5, "TVA 20%");
    assertNear(somme(res), res.coutTTC, 0.5, "le camembert totalise toujours le coût TTC");
  });

  test("Les trois parts ont les bonnes valeurs", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({});
    assertNear(part(res,'subv:cor1'), 70000, 0.5, "70% de 100k HT");
    assertNear(part(res,'fctva'), 19684.8, 0.5, "16,404% de 120k TTC");
    assertNear(part(res,'reste'), 120000 - 70000 - 19684.8, 0.5, "TTC − subvention − FCTVA");
  });

  test("Emprunts et virement de fonctionnement n'entrent PAS dans le camembert", () => {
    const st = Fixtures.simpleCor();
    st.emprunts = [mkEmprunt({id:'e1', montant:400000, annee_souscription:2027})];
    st.virement_fonctionnement[2027] = 250000;
    setState(st);
    const res = getApp().calcCompo({});
    assert(!res.parts.some(p => p.key === 'emprunts'), "aucune part Emprunts");
    assert(!res.parts.some(p => p.key === 'autofin'),  "aucune part Autofinancement");
    // Un emprunt étale la charge, il ne la réduit pas : le reste à charge est inchangé
    assertNear(part(res,'reste'), 120000 - 70000 - 19684.8, 0.5,
      "650k€ d'emprunt et de virement ne changent rien à ce que la commune paie");
  });

  // ---- Périmètre : les cases contrat filtrent les ITEMS ----

  test("Décocher un contrat retire ses items du coût total", () => {
    setState(Fixtures.multiContrat());   // CoR1 300k HT, CoR2 80k HT, hors contrat 60k HT
    const tout = getApp().calcCompo({});
    assertNear(tout.coutHT, 440000, 0.5, "tous les items");

    const cor1Seul = getApp().calcCompo({perimetre:{cor2:false, hors:false}});
    assertNear(cor1Seul.coutHT,  300000, 0.5, "seuls les items CoR1");
    assertNear(cor1Seul.coutTTC, 360000, 0.5, "300k HT × 1,20");
    assertNear(part(cor1Seul,'subv:cor1'), 300000*0.70, 0.5, "subvention CoR1");
    assertEq(part(cor1Seul,'subv:cor2'), 0, "aucun item CoR2 dans le périmètre");
    assertNear(somme(cor1Seul), cor1Seul.coutTTC, 0.5, "invariant préservé");
  });

  test("[Régression] Le reste à charge ne contient plus les items des autres contrats", () => {
    setState(Fixtures.multiContrat());
    const cor1Seul = getApp().calcCompo({perimetre:{cor2:false, hors:false}});
    // Bug de la 1re version : les cases masquaient la tranche sans retirer les items,
    // les 140k HT de CoR2 + hors contrat atterrissaient dans le reste à charge.
    const resteMax = 360000;   // ne peut pas dépasser le TTC du seul périmètre CoR1
    assert(part(cor1Seul,'reste') < resteMax,
      "le reste à charge ne peut pas dépasser le coût du périmètre retenu");
    assertNear(part(cor1Seul,'reste'), 360000 - 210000 - 360000*0.16404, 0.5,
      "reste à charge du seul CoR1");
  });

  test("Périmètre « Hors contrat » : items sans subvention, tout à la charge de la commune", () => {
    setState(Fixtures.multiContrat());
    const res = getApp().calcCompo({perimetre:{cor1:false, cor2:false}});
    assertNear(res.coutHT, 60000, 0.5, "le seul item hors contrat");
    assertNear(res.subventions, 0, 0.5, "aucune subvention possible hors contrat");
    assertNear(part(res,'reste'), 72000 - 72000*0.16404, 0.5, "TTC − FCTVA");
  });

  test("Périmètre entièrement décoché : camembert vide, pas de division par zéro", () => {
    setState(Fixtures.multiContrat());
    const res = getApp().calcCompo({perimetre:{cor1:false, cor2:false, hors:false}});
    assertEq(res.nbItems, 0, "aucun item");
    assertEq(res.coutTTC, 0, "coût nul");
    assertNear(somme(res), 0, 0.5, "toutes les parts à zéro");
  });

  // ---- Case FCTVA ----

  test("FCTVA non déduit : le montant retombe dans le reste à charge", () => {
    setState(Fixtures.simpleCor());
    const avec = getApp().calcCompo({});
    const sans = getApp().calcCompo({fctva:false});
    assert(!sans.parts.some(p => p.key === 'fctva'), "pas de tranche FCTVA");
    assertNear(part(sans,'reste'), 120000 - 70000, 0.5, "effort de trésorerie avant remboursement");
    assertNear(part(sans,'reste') - part(avec,'reste'), 19684.8, 0.5, "l'écart vaut le FCTVA");
    assertNear(sans.fctva, 19684.8, 0.5, "le montant reste calculé, pour la note sous le graphique");
    assertNear(somme(sans), sans.coutTTC, 0.5, "invariant préservé dans les deux lectures");
  });

  // ---- Période : porte sur l'année de DÉPENSE ----

  test("La période filtre les items par année de dépense", () => {
    setState(Fixtures.multiContrat());   // dépenses 2027, 2028, 2030, 2029
    const res = getApp().calcCompo({anneeDebut:2027, anneeFin:2028});
    assertNear(res.coutHT, 300000, 0.5, "items 2027 (100k) et 2028 (200k)");
    assertEq(res.nbItems, 2, "deux items dans la fenêtre");
  });

  test("Subvention et FCTVA d'un item retenu comptent en entier, même encaissés hors période", () => {
    setState(Fixtures.simpleCor());   // dépense 2027, subvention encaissée 2028
    const res = getApp().calcCompo({anneeDebut:2027, anneeFin:2027});
    assertNear(part(res,'subv:cor1'), 70000, 0.5,
      "la subvention suit l'item, pas son année d'encaissement");
    assertNear(part(res,'fctva'), 19684.8, 0.5, "idem pour le FCTVA versé en 2028");
    assertNear(somme(res), res.coutTTC, 0.5, "invariant préservé");
  });

  test("Item 2033 : son FCTVA 2034 reste compté (lecture coût du projet, pas plan de trésorerie)", () => {
    setState(Fixtures.fctva2033());
    const res = getApp().calcCompo({});
    assertNear(res.fctva, 120000*0.16404, 0.5,
      "le remboursement arrive après 2033 mais il arrive — il réduit bien le coût final");
    // Contraste assumé avec calcPlan, qui s'arrête à la fenêtre 2026-2033
    const pl = getApp().calcPlan();
    assertNear(ANNEES_TEST.reduce((s,a) => s + pl[a].fctva, 0), 0, 0.5,
      "le plan de financement, lui, ne le voit pas : horizon 2033");
  });

  test("Bornes inversées : la période est normalisée", () => {
    setState(Fixtures.simpleCor());
    const res = getApp().calcCompo({anneeDebut:2033, anneeFin:2026});
    assertEq(res.anneeDebut, 2026, "bornes remises dans l'ordre");
    assertEq(res.anneeFin, 2033, "bornes remises dans l'ordre");
    assertNear(res.coutTTC, 120000, 0.5, "périmètre complet");
  });

  // ---- Catégorie ----

  test("Filtre catégorie : coût, subvention et FCTVA limités à la catégorie", () => {
    const st = Fixtures.simpleCor();
    st.categories = ["Routes","École bâtiment"];
    st.items = [
      mkItem({id:'i1', categorie:'Routes',         cout_ht:100000, contrat_id:'cor1',
              annee_depense:2027, annee_subvention_cor:'2028'}),
      mkItem({id:'i2', categorie:'École bâtiment', cout_ht:50000,  contrat_id:'cor1',
              annee_depense:2027, annee_subvention_cor:'2028'})
    ];
    setState(st);
    const res = getApp().calcCompo({categorie:'Routes'});
    assertNear(res.coutHT, 100000, 0.5, "seul l'item Routes");
    assertNear(part(res,'subv:cor1'), 70000, 0.5, "la subvention de l'école est exclue");
    assertNear(somme(res), res.coutTTC, 0.5, "invariant préservé");
  });

  test("Filtre catégorie : le prorata de plafond reste calculé sur l'assiette du contrat", () => {
    const st = Fixtures.plafondDepasse();   // 620k HT pour un plafond 500k
    st.categories = ["Routes","Mairie divers"];
    st.items[0].categorie = 'Mairie divers';   // 200k HT
    setState(st);
    const res = getApp().calcCompo({categorie:'Mairie divers'});
    assertNear(part(res,'subv:cor1'), 200000*(500000/620000)*0.70, 1,
      "l'écrêtage est une règle du contrat, pas de la catégorie");
  });

  // ---- Cas limites ----

  test("Items inactifs exclus du coût comme des subventions", () => {
    const st = Fixtures.simpleCor();
    st.items[0].actif = false;   // 30k HT désactivé
    setState(st);
    const res = getApp().calcCompo({});
    assertNear(res.coutHT, 70000, 0.5, "seuls les items actifs");
    assertNear(part(res,'subv:cor1'), 49000, 0.5, "70% de 70k");
    assertNear(somme(res), res.coutTTC, 0.5, "invariant préservé");
  });

  test("Sur-financement : reste à charge = 0, excedent renseigné, aucune part négative", () => {
    const st = Fixtures.simpleCor();
    st.contrats[0].taux = 1.20;   // taux aberrant → subvention > coût TTC
    setState(st);
    const res = getApp().calcCompo({});
    assertEq(part(res,'reste'), 0, "jamais de part négative dans un doughnut");
    assert(res.excedent > 0, "l'anomalie est signalée");
    assert(res.parts.every(p => p.value >= 0), "aucune part négative");
  });

  test("Multi-contrats : une part par contrat, invariant préservé", () => {
    setState(Fixtures.multiContrat());
    const res = getApp().calcCompo({});
    assertNear(part(res,'subv:cor1'), 300000*0.70, 0.5, "CoR1 : 300k HT × 70%");
    assertNear(part(res,'subv:cor2'), 80000*0.50,  0.5, "CoR2 : 80k HT × 50%");
    assertNear(somme(res), res.coutTTC, 0.5, "invariant préservé");
  });

  test("TVA propre à l'item respectée dans le coût TTC", () => {
    const st = Fixtures.simpleCor();
    st.items = [mkItem({id:'i1', cout_ht:100000, taux_tva:0.10, contrat_id:'cor1',
                        annee_depense:2027, annee_subvention_cor:'2028'})];
    setState(st);
    const res = getApp().calcCompo({});
    assertNear(res.coutTTC, 110000, 0.5, "TVA 10% de l'item, pas les 20% par défaut");
    assertNear(part(res,'fctva'), 110000*0.16404, 0.5, "FCTVA sur le TTC réel");
  });

});

suite("subvVersements — source unique du plan de financement", () => {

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
