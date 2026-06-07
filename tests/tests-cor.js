/* ===================================================================
 * Tests calculs CoR (calcCor, subvItem)
 * =================================================================== */

suite("Calculs CoR (calcCor, subvItem)", () => {

  test("Assiette = somme HT items du contrat", () => {
    setState(Fixtures.simpleCor());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 100000, "Assiette doit être 30k+50k+20k=100k");
  });

  test("AssietteEff = min(assiette, plafond) quand assiette < plafond", () => {
    setState(Fixtures.simpleCor());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assietteEff, 100000, "AssietteEff = assiette quand inférieure au plafond");
  });

  test("AssietteEff = plafond quand assiette > plafond", () => {
    setState(Fixtures.plafondDepasse());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 620000, "Assiette réelle 620k");
    assertEq(cor.parContrat.cor1.assietteEff, 500000, "AssietteEff plafonnée à 500k");
  });

  test("Subvention = round(assietteEff × taux)", () => {
    setState(Fixtures.simpleCor());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.subvention, 70000, "100000 × 70% = 70000");
  });

  test("Subvention avec dépassement plafond = round(plafond × taux)", () => {
    setState(Fixtures.plafondDepasse());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.subvention, 350000, "500000 × 70% = 350000 (plafonné)");
  });

  test("[Régression C4] Reste à charge = assiette RÉELLE - subvention", () => {
    setState(Fixtures.plafondDepasse());
    const cor = getApp().calcCor();
    // Bug avant correction : reste = assietteEff (500k) - subv (350k) = 150k (FAUX)
    // Après correction : reste = assiette (620k) - subv (350k) = 270k
    assertEq(cor.parContrat.cor1.reste, 270000,
      "Reste à charge doit être 620000-350000=270000, pas 150000");
  });

  test("Mou = plafond - assiette (positif si sous plafond)", () => {
    setState(Fixtures.simpleCor());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.mou, 400000, "500000 - 100000 = 400000 de marge");
  });

  test("Mou négatif si dépassement de plafond", () => {
    setState(Fixtures.plafondDepasse());
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.mou, -120000, "500000 - 620000 = -120000");
  });

  test("subvItem retourne 0 pour item sans contrat_id", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({id:'x', cout_ht:50000, contrat_id:null});
    assertEq(getApp().subvItem(item), 0, "Item hors CoR : pas de subvention");
  });

  test("subvItem sans écrêtage = HT × taux quand assiette < plafond", () => {
    setState(Fixtures.simpleCor());
    const item = getApp().state.items[0]; // cout_ht 30000
    assertNear(getApp().subvItem(item), 21000, 0.5, "30000 × 70% = 21000");
  });

  test("subvItem avec écrêtage proratisé en cas de dépassement", () => {
    setState(Fixtures.plafondDepasse());
    // assiette 620k, plafond 500k, teff = 500/620 ≈ 0.8065
    // item.cout_ht 200000 → 200000 × 0.8065 × 0.70 ≈ 112903
    const item = getApp().state.items[0]; // cout_ht 200000
    const sv = getApp().subvItem(item);
    assertNear(sv, 200000 * (500000/620000) * 0.70, 0.1,
      "Subvention proratisée avec coefficient d'écrêtage");
  });

  test("Multi-contrat : chaque contrat indépendant", () => {
    setState(Fixtures.multiContrat());
    const cor = getApp().calcCor();
    // CoR 1 : items i1+i2 = 100k + 200k = 300k
    assertEq(cor.parContrat.cor1.assiette, 300000, "Assiette CoR 1 = 100k + 200k");
    assertEq(cor.parContrat.cor1.subvention, 210000, "Subv CoR 1 = 300k × 70%");
    // CoR 2 : item i3 = 80k
    assertEq(cor.parContrat.cor2.assiette, 80000, "Assiette CoR 2 = 80k");
    assertEq(cor.parContrat.cor2.subvention, 40000, "Subv CoR 2 = 80k × 50%");
  });

  test("État vide : pas de contrat, pas d'items → totaux à zéro", () => {
    setState(Fixtures.empty());
    const cor = getApp().calcCor();
    assertEq(cor.total.assiette, 0, "Aucune assiette");
    assertEq(cor.total.subvention, 0, "Aucune subvention");
    assertEq(cor.total.mou, 0, "Mou total = 0 si pas de contrat");
  });

  test("Item hors CoR ignoré dans le calcul du contrat", () => {
    setState(Fixtures.multiContrat()); // contient un item à 60k hors CoR
    const cor = getApp().calcCor();
    // i4 (60k) ne doit pas être compté dans cor1 ni cor2
    assertEq(cor.parContrat.cor1.assiette, 300000, "Item hors CoR exclu de cor1");
    assertEq(cor.parContrat.cor2.assiette, 80000, "Item hors CoR exclu de cor2");
  });
});
