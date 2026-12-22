/* ===================================================================
 * Tests FCTVA et TVA (fctvaItem, itemTva)
 * =================================================================== */

suite("FCTVA et TVA (fctvaItem, itemTva)", () => {

  test("[Régression C3] fctvaItem = TTC × 16,404% (taux forfaitaire, pas le taux TVA)", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:true});
    // Bug historique : utilisait itemTva (0.20) → retournait 20000 (FAUX)
    // Assiette légale = dépense TTC : 100000 × 1.20 × 0.16404 = 19684.80
    assertNear(getApp().fctvaItem(item), 19684.8, 0.5, "100000 × 1.20 × 0.16404 = 19684.80");
  });

  test("fctvaItem : assiette TTC avec taux TVA propre à l'item (10%)", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:true, taux_tva:0.10});
    // 100000 × 1.10 × 0.16404 = 18044.40
    assertNear(getApp().fctvaItem(item), 18044.4, 0.5, "100000 × 1.10 × 0.16404 = 18044.40");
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
    // 100000 × 1.20 (TTC) × 0.20 = 24000
    assertNear(getApp().fctvaItem(item), 24000, 0.5, "Avec taux_fctva à 20% → 24000");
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

  test("Cohérence : FCTVA d'un item ≠ TVA payée (FCTVA = 16,404% du TTC, TVA = 20% du HT)", () => {
    setState(Fixtures.simpleCor());
    const item = mkItem({cout_ht:100000, fctva:true, taux_tva:0.20});
    const fctva = getApp().fctvaItem(item);
    const tva = item.cout_ht * getApp().itemTva(item);
    assert(fctva !== tva, "FCTVA (19684.80) doit être différent de TVA payée (20000)");
    assertNear(fctva, 19684.8, 0.5);
    assertNear(tva, 20000, 0.5);
  });
});

suite("Taux FCTVA commun à toutes les versions (api/parametres.php)", () => {

  // Faux serveur : api/parametres.php + une version enregistrée avec son propre taux_fctva
  function mock(app, opts){
    const db = { posts:[], gets:0 };
    app.fetch = async (url, o) => {
      o = o || {};
      if (!String(url).includes('parametres.php')) throw new Error('appel inattendu : ' + url);
      if (o.method === 'POST') {
        db.posts.push({ body: JSON.parse(o.body), csrf: o.headers['X-CSRF-Token'] });
        if (opts.statutPost) return { ok:false, status:opts.statutPost, json: async () => ({ error:'refus' }) };
        return { ok:true, status:200, json: async () => ({ ok:true, taux_fctva: JSON.parse(o.body).taux_fctva, modifie_le:'2026-12-22T10:00:00+01:00', modifie_par:'test' }) };
      }
      db.gets++;
      if (opts.statutGet) return { ok:false, status:opts.statutGet, json: async () => ({}) };
      return { ok:true, status:200, json: async () => ({ taux_fctva: opts.taux ?? null, modifie_le:null, modifie_par:null }) };
    };
    return db;
  }
  async function avec(opts, fn){
    const app = getApp();
    const origFetch = app.fetch, origAlert = app.alert, origSave = app.saveState;
    const alertes = []; app.alert = m => alertes.push(m);
    let sauvegardes = 0; app.saveState = () => { sauvegardes++; };
    setState(Fixtures.simpleCor());
    app.tauxFctvaCommun = null; app.tauxFctvaLu = false;
    const db = mock(app, opts);
    try { await fn(app, db, alertes, () => sauvegardes); }
    finally {
      app.fetch = origFetch; app.alert = origAlert; app.saveState = origSave;
      app.tauxFctvaCommun = null; app.tauxFctvaLu = false; app.closeModal('modal-params');
    }
  }

  test("le taux commun prime sur celui enregistré dans la version", async () => {
    await avec({ taux:0.18 }, async app => {
      await app.chargerTauxFctva();
      const item = mkItem({cout_ht:100000, fctva:true});
      assertNear(app.fctvaItem(item), 21600, 0.01, "100000 × 1.20 × 0.18");
    });
  });

  test("jamais modifié (null) : le taux de la version s'applique, montants inchangés", async () => {
    await avec({ taux:null }, async app => {
      await app.chargerTauxFctva();
      assertNear(app.fctvaItem(mkItem({cout_ht:100000, fctva:true})), 19684.8, 0.01);
    });
  });

  test("un taux commun de 0 % est respecté (pas pris pour une absence)", async () => {
    await avec({ taux:0 }, async app => {
      await app.chargerTauxFctva();
      assertEq(app.fctvaItem(mkItem({cout_ht:100000, fctva:true})), 0);
    });
  });

  test("lecture impossible : repli sur la version, champ verrouillé", async () => {
    await avec({ statutGet:500 }, async app => {
      await app.chargerTauxFctva();
      assertNear(app.fctvaItem(mkItem({cout_ht:100000, fctva:true})), 19684.8, 0.01);
      app.openParamsModal();
      assertEq(app.document.getElementById('p-taux-fctva').disabled, true);
    });
  });

  test("le taux commun n'est pas écrit dans la version chargée (pas de faux conflit)", async () => {
    await avec({ taux:0.18 }, async app => {
      await app.chargerTauxFctva();
      assertEq(app.state.parametres.taux_fctva, 0.16404);
    });
  });

  test("l'export porte le taux réellement utilisé, sans modifier la version", async () => {
    await avec({ taux:0.18 }, async app => {
      await app.chargerTauxFctva();
      assertEq(app.donneesExport().parametres.taux_fctva, 0.18);
      assertEq(app.state.parametres.taux_fctva, 0.16404);
    });
  });

  test("Paramètres : champ affiché en % et taux envoyé en fraction avec le jeton CSRF", async () => {
    await avec({ taux:null }, async (app, db) => {
      await app.chargerTauxFctva();
      app.openParamsModal();
      const champ = app.document.getElementById('p-taux-fctva');
      assertEq(champ.value, '16.404');
      champ.value = '17.5';
      await app.saveParams();
      assertEq(db.posts.length, 1);
      assertEq(db.posts[0].body.taux_fctva, 0.175);
      assert('csrf' in db.posts[0], "en-tête X-CSRF-Token présent");
      assertNear(app.fctvaItem(mkItem({cout_ht:100000, fctva:true})), 21000, 0.01, "100000 × 1.20 × 0.175");
    });
  });

  test("Paramètres : taux inchangé → aucun envoi, le reste est enregistré", async () => {
    await avec({ taux:null }, async (app, db, alertes, nbSauvegardes) => {
      await app.chargerTauxFctva();
      app.openParamsModal();
      await app.saveParams();
      assertEq(db.posts.length, 0);
      assertEq(nbSauvegardes(), 1);
    });
  });

  test("Paramètres : taux vide ou hors 0-100 → refusé, rien n'est envoyé ni enregistré", async () => {
    for (const v of ['', '-1', '101']) {
      await avec({ taux:null }, async (app, db, alertes, nbSauvegardes) => {
        await app.chargerTauxFctva();
        app.openParamsModal();
        app.document.getElementById('p-taux-fctva').value = v;
        await app.saveParams();
        assertEq(db.posts.length, 0, "valeur « " + v + " »");
        assertEq(nbSauvegardes(), 0);
        assertEq(alertes.length, 1);
      });
    }
  });

  test("Paramètres : refus du serveur → taux affiché inchangé et alerte", async () => {
    await avec({ taux:0.18, statutPost:500 }, async (app, db, alertes) => {
      await app.chargerTauxFctva();
      app.openParamsModal();
      app.document.getElementById('p-taux-fctva').value = '20';
      await app.saveParams();
      assertEq(alertes.length, 1);
      assertNear(app.fctvaItem(mkItem({cout_ht:100000, fctva:true})), 21600, 0.01, "toujours 18 %");
    });
  });
});
