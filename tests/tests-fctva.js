/* ===================================================================
 * Tests FCTVA et TVA (fctvaItem, itemTva)
 * =================================================================== */

suite("FCTVA et TVA (fctvaItem, itemTva)", () => {

  test("[Régression C3] fctvaItem = HT × 16,404% (pas le taux TVA)", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:true});
    // Bug avant : utilisait itemTva (0.20) → retournait 20000 (FAUX)
    // Après correction : utilise taux_fctva (0.16404) → retourne 16404
    assertNear(getApp().fctvaItem(item), 16404, 0.5, "100000 × 0.16404 = 16404");
  });

  test("fctvaItem = 0 si fctva désactivé", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:false});
    assertEq(getApp().fctvaItem(item), 0, "fctva=false → pas de remboursement");
  });

  test("fctvaItem = 0 si cout_ht = 0", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:0, fctva:true});
    assertEq(getApp().fctvaItem(item), 0, "Pas de dépense → pas de FCTVA");
  });

  test("fctvaItem = 0 si cout_ht négatif (cas pathologique)", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:-1000, fctva:true});
    assertEq(getApp().fctvaItem(item), 0, "Coût négatif refusé");
  });

  test("fctvaItem utilise un taux_fctva personnalisé si présent", () => {
    const s = Fixtures.simpleCor();
    s.parametres.taux_fctva = 0.20; // Valeur exotique pour test
    setState(s);
    const item = mkItem({cout_ht:100000, fctva:true});
    assertNear(getApp().fctvaItem(item), 20000, 0.5, "Avec taux_fctva à 20% → 20000");
  });

  test("itemTva retourne le taux propre à l'item s'il est défini", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({taux_tva:0.10});
    assertEq(getApp().itemTva(item), 0.10, "Taux item override le défaut");
  });

  test("itemTva fallback sur taux_tva_defaut si item.taux_tva null", () => {
    const s = Fixtures.simpleCor();
    s.parametres.taux_tva_defaut = 0.20;
    setState(s);
    const item = mkItem({taux_tva:null});
    assertEq(getApp().itemTva(item), 0.20, "Fallback sur défaut 20%");
  });

  test("itemTva fallback ultime sur 0.10 si tout est absent", () => {
    const s = Fixtures.simpleCor();
    delete s.parametres.taux_tva_defaut;
    setState(s);
    const item = mkItem({taux_tva:null});
    assertEq(getApp().itemTva(item), 0.10, "Fallback ultime sur 10%");
  });

  test("Cohérence : FCTVA d'un item ≠ TVA payée (FCTVA = 16,404%, TVA = 20%)", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:true, taux_tva:0.20});
    const fctva = getApp().fctvaItem(item);
    const tva = item.cout_ht * getApp().itemTva(item);
    assert(fctva !== tva, "FCTVA (16404) doit être différent de TVA payée (20000)");
    assertNear(fctva, 16404, 0.5);
    assertNear(tva, 20000, 0.5);
  });
});
