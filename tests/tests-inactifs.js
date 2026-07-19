/* ===================================================================
 * Tests items désactivés (actif:false)
 * Vérifie que les items inactifs sont exclus de tous les calculs
 * et de la checklist du dossier.
 * =================================================================== */

suite("Items désactivés (actif:false)", () => {

  test("calcCor : item désactivé exclu de l'assiette", () => {
    const s = Fixtures.simpleCor();
    // Désactive le 2e item (50k)
    s.items[1].actif = false;
    setState(s);
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 50000,
      "Assiette = 30k + 20k = 50k (item de 50k désactivé)");
  });

  test("calcCor : tous items désactivés → assiette 0", () => {
    const s = Fixtures.simpleCor();
    s.items.forEach(i => i.actif = false);
    setState(s);
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 0);
    assertEq(cor.parContrat.cor1.subvention, 0);
  });

  test("subvItem : retourne 0 pour un item désactivé", () => {
    const s = Fixtures.simpleCor();
    setState(s);
    const item = mkItem({cout_ht:50000, contrat_id:'cor1', actif:false});
    assertEq(getApp().subvItem(item), 0,
      "Item désactivé ne perçoit pas de subvention");
  });

  test("fctvaItem : retourne 0 pour un item désactivé", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:true, actif:false});
    assertEq(getApp().fctvaItem(item), 0,
      "Item désactivé n'a pas de FCTVA");
  });

  test("calcPlan : dépenses HT exclues si item désactivé", () => {
    const s = Fixtures.simpleCor();
    s.items[0].actif = false; // 30k désactivé
    setState(s);
    const pl = getApp().calcPlan();
    assertEq(pl[2027].travaux_ht, 70000, "100k - 30k = 70k");
  });

  test("calcPlan : dépenses TTC exclues si item désactivé", () => {
    const s = Fixtures.simpleCor();
    s.items[0].actif = false; // 30k désactivé
    setState(s);
    const pl = getApp().calcPlan();
    assertNear(pl[2027].travaux, 70000 * 1.20, 0.5, "TTC = 70k × 1.20");
  });

  test("calcPlan : FCTVA exclu si item désactivé", () => {
    const s = Fixtures.simpleCor();
    s.items[0].actif = false; // 30k désactivé
    setState(s);
    const pl = getApp().calcPlan();
    // FCTVA total = (50k + 20k) TTC × 16.404% = 70k × 1.20 × 0.16404
    assertNear(pl[2028].fctva, 70000 * 1.20 * 0.16404, 1);
  });

  test("calcPlan : subvention exclue si item désactivé", () => {
    const s = Fixtures.simpleCor();
    s.items[0].actif = false; // 30k désactivé
    setState(s);
    const pl = getApp().calcPlan();
    // Subv = 70k × 70% = 49000
    assertNear(pl[2028].subv, 49000, 1);
  });

  test("calcChecklist : item désactivé exclu du compteur d'items CoR", () => {
    const s = Fixtures.dossierCor({
      items: [
        mkItem({id:'a', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:['p.jpg'], devis:['d.pdf']}),
        mkItem({id:'b', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:[], devis:[], actif:false}) // Inactif, devrait être ignoré
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    // L'item désactivé 'b' ne doit pas faire échouer la checklist photos/devis
    const photo = items.find(i => i.piece.includes("photographique"));
    assertEq(photo.statut, "ok",
      "Item désactivé sans photo ne doit pas casser la checklist");
  });

  test("calcChecklist : 'Au moins 1 item' OK même si seul item actif présent", () => {
    const s = Fixtures.dossierCor({
      items: [
        mkItem({id:'a', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:['p.jpg'], devis:['d.pdf']}),
        mkItem({id:'b', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                actif:false})
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const prog = items.find(i => i.piece.includes("Programme"));
    assertEq(prog.statut, "ok", "1 actif suffit même si 1 désactivé présent");
  });

  test("calcChecklist : tous items désactivés → 'Aucune opération'", () => {
    const s = Fixtures.dossierCor({
      items: [
        mkItem({id:'a', cout_ht:50000, contrat_id:'cor1', annee_depense:2027, actif:false}),
        mkItem({id:'b', cout_ht:30000, contrat_id:'cor1', annee_depense:2028, actif:false})
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const prog = items.find(i => i.piece.includes("Programme"));
    assertEq(prog.statut, "ko",
      "Tous items désactivés → comme si aucun item");
  });

  test("Réactivation : items.forEach(i => i.actif=true) restaure les calculs", () => {
    const s = Fixtures.simpleCor();
    s.items.forEach(i => i.actif = false);
    setState(s);
    let cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 0, "Initialement tous désactivés");

    // Réactivation
    s.items.forEach(i => i.actif = true);
    setState(s);
    cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 100000, "Après réactivation : assiette restaurée");
  });

  test("Item sans champ actif (legacy) est considéré actif par défaut", () => {
    const s = Fixtures.simpleCor();
    delete s.items[0].actif; // Item sans champ
    setState(s);
    const cor = getApp().calcCor();
    assertEq(cor.parContrat.cor1.assiette, 100000,
      "Item sans champ actif = considéré actif (backward compat)");
  });
});
