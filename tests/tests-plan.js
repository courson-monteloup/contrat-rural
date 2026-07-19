/* ===================================================================
 * Tests plan pluriannuel (calcPlan)
 * =================================================================== */

suite("Plan pluriannuel (calcPlan)", () => {

  test("Dépenses HT par année = somme des HT items de cette année", () => {
    setState(Fixtures.simpleCor());
    const pl = getApp().calcPlan();
    assertEq(pl[2027].travaux_ht, 100000, "Items 30k+50k+20k tous en 2027");
    assertEq(pl[2026].travaux_ht, 0, "Aucun item en 2026");
  });

  test("Dépenses TTC = HT × (1 + taux_TVA)", () => {
    setState(Fixtures.simpleCor()); // taux_tva_defaut = 20%
    const pl = getApp().calcPlan();
    assertNear(pl[2027].travaux, 100000 * 1.20, 0.5, "TTC = HT × 1.20 = 120000");
  });

  test("FCTVA versé en N+1 de l'année de dépense", () => {
    setState(Fixtures.simpleCor());
    const pl = getApp().calcPlan();
    // 3 items × FCTVA (TTC × 0.16404) tous en 2027 → FCTVA encaissé en 2028
    const fctvaTotal = 100000 * 1.20 * 0.16404;
    assertNear(pl[2028].fctva, fctvaTotal, 1, "FCTVA encaissé en N+1");
    assertEq(pl[2027].fctva, 0, "Aucun FCTVA en 2027");
  });

  test("Subvention sans acompte versée en année_subvention_cor", () => {
    setState(Fixtures.simpleCor());
    const pl = getApp().calcPlan();
    // 100k × 70% = 70000, versée en 2028
    assertNear(pl[2028].subv, 70000, 1, "Subv totale en année 2028");
    assertEq(pl[2027].subv, 0, "Aucune subv en 2027");
  });

  test("Subvention avec acompte 30% : 30% en année_acompte, 70% en année_subvention_cor", () => {
    setState(Fixtures.acompte());
    const pl = getApp().calcPlan();
    // sv = 100k × 70% = 70000, acompte 30% = 21000, solde = 49000
    assertNear(pl[2027].subv, 21000, 1, "Acompte 30% en 2027");
    assertNear(pl[2029].subv, 49000, 1, "Solde 70% en 2029");
  });

  test("Subvention avec acompte 100% : tout en année_acompte", () => {
    const s = Fixtures.acompte();
    s.items[0].acompte_pct = 100;
    setState(s);
    const pl = getApp().calcPlan();
    assertNear(pl[2027].subv, 70000, 1, "Acompte 100% = totalité en 2027");
    assertEq(pl[2029].subv, 0, "Rien en année de solde");
  });

  test("Emprunt souscrit ajouté à emp_new l'année de souscription", () => {
    const s = Fixtures.simpleCor();
    s.emprunts = [mkEmprunt({nom:'Test', montant:50000, annee_souscription:2027,
                              mois_souscription:1, duree_ans:10, taux:3.0,
                              type:'annuites_constantes'})];
    setState(s);
    const pl = getApp().calcPlan();
    assertEq(pl[2027].emp_new, 50000, "Capital reçu en 2027");
    assertEq(pl[2028].emp_new, 0, "Aucun nouvel emprunt en 2028");
  });

  test("Virements de fonctionnement par année", () => {
    const s = Fixtures.simpleCor();
    s.virement_fonctionnement[2027] = 15000;
    s.virement_fonctionnement[2028] = 20000;
    setState(s);
    const pl = getApp().calcPlan();
    assertEq(pl[2027].vir, 15000);
    assertEq(pl[2028].vir, 20000);
  });

  test("Solde annuel = recettes - dépenses", () => {
    const s = Fixtures.simpleCor();
    s.virement_fonctionnement[2027] = 50000;
    setState(s);
    const pl = getApp().calcPlan();
    // 2027 : dépenses = 120k TTC, recettes = 50k vir → solde = -70k
    assertNear(pl[2027].dep, 120000, 1);
    assertNear(pl[2027].rec, 50000, 1);
    assertNear(pl[2027].sol, -70000, 1, "Solde négatif si dépenses > recettes");
  });

  test("Solde cumulé = trésorerie initiale + somme des soldes annuels", () => {
    const s = Fixtures.simpleCor();
    s.parametres.tresorerie_initiale = 200000;
    s.virement_fonctionnement[2026] = 50000;
    s.virement_fonctionnement[2027] = 50000;
    setState(s);
    const pl = getApp().calcPlan();
    // 2026 : solde 50000 → cum = 200k + 50k = 250k
    assertNear(pl[2026].cum, 250000, 1, "Cumul 2026 = tréso + solde 2026");
    // 2027 : sol = 50000-120000 = -70000 (subv en 2028 pas encore versée)
    assertNear(pl[2027].cum, 250000 - 70000, 1);
  });

  test("Items hors ANNEES ignorés du plan", () => {
    const s = Fixtures.simpleCor();
    s.items.push(mkItem({id:'old', cout_ht:9999, annee_depense:2020, contrat_id:null}));
    setState(s);
    const pl = getApp().calcPlan();
    // Aucun pl[2020] ne doit exister
    assertEq(pl[2020], undefined, "Pas d'entrée 2020 dans le plan");
    assertEq(pl[2027].travaux_ht, 100000, "L'item 2020 n'a pas pollué les autres années");
  });

  test("Items sans contrat_id ne génèrent pas de subvention CoR", () => {
    const s = Fixtures.simpleCor();
    s.items.push(mkItem({id:'sans', cout_ht:50000, contrat_id:null,
                          annee_depense:2027, fctva:true}));
    setState(s);
    const pl = getApp().calcPlan();
    // Subv totale 2028 doit toujours être 70k (item sans contrat exclu)
    assertNear(pl[2028].subv, 70000, 1, "Item hors CoR ne contribue pas à la subv");
  });

  test("[Régression M15] FCTVA item 2033 (N+1=2034) absent du plan annuel mais compté ailleurs", () => {
    setState(Fixtures.fctva2033());
    const pl = getApp().calcPlan();
    // Le plan annuel ne contient pas 2034
    assertEq(pl[2033].fctva, 0, "FCTVA 2033 n'apparaît pas en 2033 (encaissé en 2034)");
    // Le total FCTVA correctement calculé via fctvaItem direct (cf. tests-fctva)
    const item = getApp().state.items[0];
    assertNear(getApp().fctvaItem(item), 100000 * 1.20 * 0.16404, 1,
      "FCTVA d'un item 2033 reste calculable directement (KPI total)");
  });

  test("Multi-année : chaque item versé sur sa propre année", () => {
    setState(Fixtures.multiContrat());
    const pl = getApp().calcPlan();
    // i1 en 2027 (100k), i2 en 2028 (200k), i3 en 2030 (80k), i4 en 2029 (60k)
    assertEq(pl[2027].travaux_ht, 100000);
    assertEq(pl[2028].travaux_ht, 200000);
    assertEq(pl[2029].travaux_ht, 60000);
    assertEq(pl[2030].travaux_ht, 80000);
  });

  test("Dette existante (annuités d'emprunts antérieurs) ajoutée aux dépenses", () => {
    const s = Fixtures.empty();
    s.parametres.dette_existante[2027] = 30000;
    setState(s);
    const pl = getApp().calcPlan();
    assertEq(pl[2027].dette, 30000);
    assertEq(pl[2027].dep, 30000, "Dette intégrée dans dépenses totales");
  });
});
