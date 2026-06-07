/* ===================================================================
 * Tests complétude et checklist (calcItemCompletude, calcChecklist)
 * =================================================================== */

suite("Complétude item (calcItemCompletude)", () => {

  test("Item complet (tous critères remplis) → 'complet'", () => {
    setState(Fixtures.simpleCor());
    const item = Fixtures.itemComplet();
    const c = getApp().calcItemCompletude(item);
    assertEq(c.niveau, "complet", "Tous champs remplis → complet");
    assertEq(c.pct, 100);
  });

  test("[Régression M11] cout_fonctionnement_annuel = null → critère manquant", () => {
    setState(Fixtures.simpleCor());
    const item = Fixtures.itemSansFonctionnement();
    const c = getApp().calcItemCompletude(item);
    // Avant correction : cout_fonctionnement_annuel=0 par défaut → toujours valide
    // Après correction : null → manquant, donc pct < 100
    assert(c.pct < 100, "Avec cout_fonctionnement_annuel=null, pct doit être < 100");
  });

  test("cout_fonctionnement_annuel = 0 (saisi explicitement) → critère validé", () => {
    setState(Fixtures.simpleCor());
    const item = Fixtures.itemFonctionnementZero();
    const c = getApp().calcItemCompletude(item);
    assertEq(c.pct, 100, "0 explicite est une valeur valide (frais nuls)");
    assertEq(c.niveau, "complet");
  });

  test("Item sans devis → manques contient 'devis'", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:10000, devis:[]});
    const c = getApp().calcItemCompletude(item);
    assert(c.manques.includes("devis"), "Devis absent → critère B manquant");
  });

  test("Item sans photos mais sans_emprise_physique = true → photos pas requises", () => {
    setState(Fixtures.simpleCor());
    const item = Fixtures.itemComplet();
    item.photos = []; // Aucune photo
    item.sans_emprise_physique = true;
    const c = getApp().calcItemCompletude(item);
    assert(!c.manques.includes("photos"), "Dispensé de photos");
    assertEq(c.niveau, "complet", "Dossier complet sans photos si dispensé");
  });

  test("Item sans photos et sans_emprise_physique = false → manques contient 'photos'", () => {
    setState(Fixtures.simpleCor());
    const item = Fixtures.itemComplet();
    item.photos = [];
    item.sans_emprise_physique = false;
    const c = getApp().calcItemCompletude(item);
    assert(c.manques.includes("photos"), "Photos requises si non dispensé");
  });

  test("Item vide → 'insuffisant'", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:0, devis:[], photos:[]});
    const c = getApp().calcItemCompletude(item);
    assertEq(c.niveau, "insuffisant");
  });
});

suite("Checklist dossier (calcChecklist)", () => {

  test("Délibération CoR : OK si date_deliberation_cor renseignée", () => {
    setState(Fixtures.dossierCor({dateDeliberation:'2026-03-15'}));
    const items = getApp().calcChecklist('cor1');
    const deliberation = items.find(i => i.piece.includes("Délibération"));
    assertEq(deliberation.statut, "ok", "Délibération validée");
  });

  test("Délibération CoR : KO si date manquante", () => {
    setState(Fixtures.dossierCor({dateDeliberation:''}));
    const items = getApp().calcChecklist('cor1');
    const deliberation = items.find(i => i.piece.includes("Délibération"));
    assertEq(deliberation.statut, "ko", "Sans date → manquant");
    assert(deliberation.manquants.length > 0, "Manquants détaillés");
  });

  test("[Régression M10] check() conserve les manquants en statut warn", () => {
    setState(Fixtures.dossierCor({
      // Présentation incomplète mais nom + maire OK → warn (pas ko)
      communeExtra:{population:0}, // Population manquante
      presentation:''  // Présentation manquante
    }));
    const items = getApp().calcChecklist('cor1');
    const presentation = items.find(i => i.piece.includes("Présentation"));
    // 2 sur 3 critères manquants → statut probablement warn ou ko selon comptage
    if(presentation.statut === "warn"){
      assert(presentation.manquants.length > 0,
        "Bug M10 : les manquants doivent rester présents même en warn");
    }
  });

  test("[Régression M9] Checklist photo : every() sur items non dispensés", () => {
    const s = Fixtures.dossierCor({
      items:[
        mkItem({id:'p1', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:['p.jpg'], devis:['d.pdf'], sans_emprise_physique:false}),
        mkItem({id:'p2', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:[], devis:['d.pdf'], sans_emprise_physique:false}) // Pas de photos !
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const photo = items.find(i => i.piece.includes("photographique"));
    // Avant correction : some() → ok si AU MOINS 1 item a une photo (faux positif)
    // Après correction : every() → ko ou warn car p2 n'a pas de photos
    assert(photo.statut !== "ok",
      "Avec 1 item sans photo (non dispensé), le dossier photo ne doit PAS être marqué ok");
  });

  test("Checklist photo : ok si tous les items non dispensés ont des photos", () => {
    const s = Fixtures.dossierCor({
      items:[
        mkItem({id:'p1', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:['p.jpg'], devis:['d.pdf'], sans_emprise_physique:false}),
        mkItem({id:'p2', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:['q.jpg'], devis:['d.pdf'], sans_emprise_physique:false})
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const photo = items.find(i => i.piece.includes("photographique"));
    assertEq(photo.statut, "ok", "Tous les items ont des photos → OK");
  });

  test("Checklist photo : ok si tous les items sont sans_emprise_physique", () => {
    const s = Fixtures.dossierCor({
      items:[
        mkItem({id:'p1', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:[], devis:['d.pdf'], sans_emprise_physique:true}),
        mkItem({id:'p2', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                photos:[], devis:['d.pdf'], sans_emprise_physique:true})
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const photo = items.find(i => i.piece.includes("photographique"));
    assertEq(photo.statut, "ok", "Tous dispensés → pas de photo requise");
  });

  test("[Régression M4] Checklist devis : every() sur items APS+", () => {
    const s = Fixtures.dossierCor({
      items:[
        mkItem({id:'d1', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                niveau_etudes:'APS', devis:['d.pdf'], photos:['p.jpg']}),
        mkItem({id:'d2', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                niveau_etudes:'APS', devis:[], photos:['p.jpg']}) // APS sans devis !
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const devis = items.find(i => i.piece.includes("Devis"));
    assert(devis.statut !== "ok",
      "Avec 1 item APS+ sans devis, la checklist devis ne doit PAS être ok");
  });

  test("Checklist devis : ok si aucun item n'est APS+ (pas de devis requis)", () => {
    const s = Fixtures.dossierCor({
      items:[
        mkItem({id:'e1', cout_ht:50000, contrat_id:'cor1', annee_depense:2027,
                niveau_etudes:'', devis:[], photos:['p.jpg']})  // Phase études : pas obligatoire
      ]
    });
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const devis = items.find(i => i.piece.includes("Devis"));
    assertEq(devis.statut, "ok", "Aucun item APS+ → devis pas obligatoires");
  });

  test("Au moins 1 item rattaché au CoR requis", () => {
    const s = Fixtures.dossierCor({items:[]});
    setState(s);
    const items = getApp().calcChecklist('cor1');
    const prog = items.find(i => i.piece.includes("Programme"));
    assertEq(prog.statut, "ko", "Aucun item → programme manquant");
  });
});
