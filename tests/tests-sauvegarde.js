/* ===================================================================
 * Tests sauvegarde serveur — scénarios de perte de données (audit 2026-10-11)
 * Faux serveur fidèle à api/state.php : révision, 409 si X-Base-Rev périmé,
 * latence (deux POST peuvent être en vol en même temps).
 * =================================================================== */

suite("Sauvegarde serveur — aucune perte de données", () => {

  function mockServeur(app, init){
    const db = { rev: init.rev, data: init.data, posts: [], gets: 0, statutPost: init.statutPost || [] };
    app.fetch = async (url, opts) => {
      opts = opts || {};
      if (String(url).includes('portail.php')) {
        return { ok:true, status:200, json: async () => ({ compte:{id:1}, csrf_token:'jeton-neuf' }) };
      }
      // Taux commun (tests-fctva.js) : pas un chargement de version, non compté dans db.gets
      if (String(url).includes('parametres.php')) {
        return { ok:true, status:200, json: async () => ({ taux_fctva:null, modifie_le:null, modifie_par:null }) };
      }
      if (opts.method === 'POST') {
        const base = opts.headers['X-Base-Rev'];
        const csrf = opts.headers['X-CSRF-Token'];
        await new Promise(r => setTimeout(r, 15));
        db.posts.push({ base, csrf, remplace: opts.headers['X-Remplace-Version'] });
        const forcé = db.statutPost.shift();
        if (forcé) return { ok:false, status:forcé, json: async () => ({ error:'forcé '+forcé }) };
        if (base !== undefined && base !== db.rev) {
          return { ok:false, status:409, json: async () => ({ error:'Conflict', rev:db.rev }) };
        }
        db.rev = 'r' + db.posts.length;
        db.data = JSON.parse(opts.body);
        return { ok:true, status:200, json: async () => ({ ok:true, rev:db.rev }) };
      }
      db.gets++;
      return { ok:true, status:200, headers:{ get: h => h === 'X-State-Rev' ? db.rev : null },
               json: async () => db.data };
    };
    return db;
  }

  // Clés localStorage commençant par un préfixe
  function cles(app, prefixe){
    const out = [];
    for (let k = 0; k < app.localStorage.length; k++) { const c = app.localStorage.key(k); if (c.startsWith(prefixe)) out.push(c); }
    return out;
  }
  function nettoyer(app, user){
    app.localStorage.removeItem('contrat_rural_state:' + user);
    [...cles(app, 'contrat_rural_unsynced:' + user + ':'), ...cles(app, 'contrat_rural_secours:' + user + ':')].forEach(c => app.localStorage.removeItem(c));
    app.localStorage.removeItem('contrat_rural_user');
    app.serverRev = null; app.conflitServeur = false; app.nonSynchro = false; app.modeSecours = null;
    app.state.ui.userName = '';
    app.afficherBandeauSynchro(null);
  }

  test("[A1] deux sauvegardes rapprochées : sérialisées, pas de faux conflit", async () => {
    const app = getApp();
    const origFetch = app.fetch, origAlert = app.alert;
    let alerts = 0; app.alert = () => { alerts++; };
    setState(Fixtures.simpleCor());
    app.state.ui.userName = 'testA1';
    const db = mockServeur(app, { rev:'r0', data:null });
    app.serverRev = 'r0'; app.conflitServeur = false;
    try {
      const p1 = app.saveToServer();          // ex. onchange d'un champ
      const p2 = app.saveToServer();          // ex. clic immédiat sur « Sauvegarder »
      const [ok1, ok2] = await Promise.all([p1, p2]);
      assertEq(ok1, true, "1re sauvegarde réussie");
      assertEq(ok2, true, "2e sauvegarde réussie (pas de 409)");
      assertEq(db.posts[1].base, 'r1', "La 2e part avec la révision renvoyée par la 1re");
      assertEq(app.conflitServeur, false, "Aucun conflit mémorisé");
      assertEq(alerts, 0, "Aucune alerte de conflit");
    } finally { app.fetch = origFetch; app.alert = origAlert; nettoyer(app, 'testA1'); }
  });

  test("[A2] chargement initial en échec, sans copie locale : données d'exemple, rien n'est écrit", async () => {
    const app = getApp();
    const origLoad = app.loadFromServer, origFetch = app.fetch;
    let posts = 0;
    app.localStorage.setItem('contrat_rural_user', 'testA2');
    app.localStorage.removeItem('contrat_rural_state:testA2');
    app.loadFromServer = async () => ({ ok:false, data:null });
    app.fetch = async (u, o) => { if (o && o.method === 'POST') posts++; return { ok:true, json: async () => ({}) }; };
    try {
      app.serverRev = null;
      await app.loadState();
      assertEq(app.modeSecours, 'usine', "Mode données d'exemple");
      assertEq(app.serverRev, null, "Aucune révision connue");
      app.saveState();
      const ok = await app.saveToServer();
      assertEq(ok, false, "La sauvegarde serveur est refusée");
      assertEq(posts, 0, "Aucun POST : la vraie version serveur n'est jamais écrasée");
      assertEq(app.localStorage.getItem('contrat_rural_state:testA2'), null,
        "Les données d'exemple ne deviennent pas une copie locale");
      assertEq(app.document.getElementById('sync-banner').hidden, false, "Bandeau visible");
    } finally { app.loadFromServer = origLoad; app.fetch = origFetch; nettoyer(app, 'testA2'); }
  });

  test("[A3] chargement initial en échec avec copie locale : modifications gardées et marquées non envoyées", async () => {
    const app = getApp();
    const origLoad = app.loadFromServer, origFetch = app.fetch;
    let posts = 0;
    const local = Fixtures.simpleCor();
    local.items = [mkItem({ id:'loc1', item:'Local', cout_ht:1000, contrat_id:'cor1' })];
    app.localStorage.setItem('contrat_rural_user', 'testA3');
    app.localStorage.setItem('contrat_rural_state:testA3', JSON.stringify(local));
    app.loadFromServer = async () => ({ ok:false, data:null });
    app.fetch = async (u, o) => { if (o && o.method === 'POST') posts++; return { ok:true, json: async () => ({}) }; };
    try {
      app.serverRev = null;
      await app.loadState();
      assertEq(app.modeSecours, 'cache', "Copie locale affichée");
      assert(app.state.items.some(i => i.id === 'loc1'), "La copie locale est chargée");
      app.state.items[0].cout_ht = 2000;
      app.saveState();
      await app.saveToServer();
      assertEq(posts, 0, "Rien n'est envoyé sans révision de base");
      const k = cles(app, 'contrat_rural_unsynced:testA3:');
      assertEq(k.length, 1, "Copie « non envoyée » de cet onglet");
      const copie = JSON.parse(app.localStorage.getItem(k[0])).state;
      assertEq(copie.items[0].cout_ht, 2000, "La modification est conservée localement");
    } finally { app.loadFromServer = origLoad; app.fetch = origFetch; nettoyer(app, 'testA3'); }
  });

  test("[A4] session expirée : refus visible, drapeau posé, puis au rechargement « garder la version serveur » télécharge la copie locale", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm, origDl = app.triggerDownload;
    let telechargements = 0; app.triggerDownload = () => { telechargements++; };
    const serveur = Fixtures.simpleCor();
    serveur.items = [mkItem({ id:'srv1', item:'Serveur', cout_ht:5000, contrat_id:'cor1' })];
    const db = mockServeur(app, { rev:'r0', data:serveur, statutPost:[401] });
    setState(Fixtures.simpleCor());
    app.state.items = [mkItem({ id:'mod1', item:'Saisie hors session', cout_ht:777, contrat_id:'cor1' })];
    app.state.ui.userName = 'testA4';
    app.serverRev = 'r0'; app.conflitServeur = false; app.modeSecours = null;
    try {
      app.saveLocal();
      const ok = await app.saveToServer();
      assertEq(ok, false, "Sauvegarde refusée (401)");
      assertEq(app.nonSynchro, true, "Modifications marquées non envoyées");
      assert(/Session expirée/.test(app.document.getElementById('sync-banner').textContent), "Bandeau « session expirée »");
      // Rechargement de la page après reconnexion : la version serveur est plus ancienne
      app.localStorage.setItem('contrat_rural_user', 'testA4');
      app.confirm = () => false;   // l'élu choisit la version du serveur
      await app.loadState();
      assert(app.state.items.some(i => i.id === 'srv1'), "Version serveur appliquée");
      const secours = cles(app, 'contrat_rural_secours:testA4:').map(c => app.localStorage.getItem(c));
      assert(secours.length === 1 && secours[0].includes('mod1'), "La saisie locale est conservée en copie de secours");
      assertEq(telechargements, 1, "La copie de secours est aussi téléchargée");
      assertEq(cles(app, 'contrat_rural_unsynced:testA4:').length, 0, "Plus de copie en attente");
    } finally { app.fetch = origFetch; app.confirm = origConfirm; app.triggerDownload = origDl; nettoyer(app, 'testA4'); }
  });

  test("[A5] au rechargement, « garder cet ordinateur » renvoie la saisie au serveur avec la bonne révision", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm;
    const serveur = Fixtures.simpleCor();
    serveur.items = [mkItem({ id:'srv1', item:'Serveur', cout_ht:5000, contrat_id:'cor1' })];
    const db = mockServeur(app, { rev:'r9', data:serveur });
    const local = Fixtures.simpleCor();
    local.items = [mkItem({ id:'mod1', item:'Saisie hors session', cout_ht:777, contrat_id:'cor1' })];
    app.localStorage.setItem('contrat_rural_user', 'testA5');
    app.localStorage.setItem('contrat_rural_unsynced:testA5:ongletX', JSON.stringify({ depuis:'2026-10-11T10:00:00Z', maj:'2026-10-11T11:00:00Z', raison:'session', state:local }));
    app.confirm = () => true;
    try {
      await app.loadState();
      await app.saveToServer();   // attend la file de sauvegardes
      assert(app.state.items.some(i => i.id === 'mod1'), "Version locale appliquée");
      assert(db.posts.length >= 1, "La version locale est envoyée");
      assertEq(db.posts[0].base, 'r9', "Envoyée avec la révision serveur chargée (pas d'écriture aveugle)");
      assertEq(db.posts[0].remplace, '1', "Remplacement signalé : le serveur épingle la version écrasée");
      assert(db.data.items.some(i => i.id === 'mod1'), "Le serveur contient la saisie");
      assertEq(cles(app, 'contrat_rural_unsynced:testA5:').length, 0, "Plus de copie en attente après envoi");
    } finally { app.fetch = origFetch; app.confirm = origConfirm; nettoyer(app, 'testA5'); }
  });

  test("[A6] jeton CSRF périmé (403) : rafraîchi depuis le portail puis renvoi", async () => {
    const app = getApp();
    const origFetch = app.fetch;
    const db = mockServeur(app, { rev:'r0', data:null, statutPost:[403] });
    setState(Fixtures.simpleCor());
    app.state.ui.userName = 'testA6';
    app.serverRev = 'r0'; app.conflitServeur = false; app.modeSecours = null;
    try {
      const ok = await app.saveToServer();
      assertEq(ok, true, "Sauvegarde réussie après rafraîchissement du jeton");
      assertEq(db.posts.length, 2, "Un seul renvoi");
      assertEq(db.posts[1].csrf, 'jeton-neuf', "Le nouveau jeton est utilisé");
      assertEq(app.nonSynchro, false, "Rien en attente");
    } finally { app.fetch = origFetch; nettoyer(app, 'testA6'); }
  });

  test("[A7] conflit réel (409) : saisie gardée localement et proposée au rechargement", async () => {
    const app = getApp();
    const origFetch = app.fetch, origAlert = app.alert;
    app.alert = () => {};
    const db = mockServeur(app, { rev:'autre-rev', data:null });
    setState(Fixtures.simpleCor());
    app.state.ui.userName = 'testA7';
    app.serverRev = 'r0'; app.conflitServeur = false; app.modeSecours = null;
    try {
      app.saveLocal();
      const ok = await app.saveToServer();
      assertEq(ok, false, "Conflit détecté");
      assertEq(cles(app, 'contrat_rural_unsynced:testA7:').length, 1,
        "Copie posée : au rechargement, l'élu choisira la version à garder");
    } finally { app.fetch = origFetch; app.alert = origAlert; nettoyer(app, 'testA7'); }
  });

  test("[R1] deux onglets : la sauvegarde réussie d'un onglet n'efface pas la saisie en attente de l'autre", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm;
    const serveur = Fixtures.simpleCor();
    serveur.items = [mkItem({ id:'base', item:'Base', cout_ht:100, contrat_id:'cor1' })];
    const db = mockServeur(app, { rev:'r0', data:serveur });
    const ongletB = Fixtures.simpleCor();
    ongletB.items = [mkItem({ id:'saisieB', item:'Saisie B importante', cout_ht:999, contrat_id:'cor1' })];
    app.localStorage.setItem('contrat_rural_unsynced:testR1:ongletB', JSON.stringify({ depuis:'2026-10-11T09:00:00Z', maj:'2026-10-11T09:05:00Z', raison:'conflit', state:ongletB }));
    let dialogues = 0; app.confirm = () => { dialogues++; return true; };
    try {
      // Cet onglet (A) modifie et sauvegarde avec succès
      setState(serveur); app.state.ui.userName = 'testR1';
      app.serverRev = 'r0'; app.conflitServeur = false; app.modeSecours = null; app.nonSynchro = false;
      app.state.items.push(mkItem({ id:'saisieA', cout_ht:5, contrat_id:'cor1' }));
      app.saveState(); await app.saveToServer();
      assert(app.localStorage.getItem('contrat_rural_unsynced:testR1:ongletB') !== null, "La copie de B survit");
      // B recharge : le choix lui est proposé
      app.localStorage.setItem('contrat_rural_user', 'testR1');
      await app.loadState(); await app.saveToServer();
      assertEq(dialogues, 1, "Dialogue de choix affiché");
      assert(db.data.items.some(i => i.id === 'saisieB'), "La saisie de B est envoyée");
    } finally { app.fetch = origFetch; app.confirm = origConfirm; nettoyer(app, 'testR1'); }
  });

  test("[R1b] copie d'un autre onglet en cours d'envoi (< 30 s) ou déjà sur le serveur : pas de dialogue", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm;
    const serveur = Fixtures.simpleCor();
    mockServeur(app, { rev:'r0', data:serveur });
    app.localStorage.setItem('contrat_rural_unsynced:testR1b:enVol', JSON.stringify({ maj:new Date().toISOString(), raison:'envoi', state:Fixtures.plafondDepasse() }));
    app.localStorage.setItem('contrat_rural_unsynced:testR1b:dejaRecu', JSON.stringify({ maj:'2026-10-11T08:00:00Z', raison:'session', state:serveur }));
    let dialogues = 0; app.confirm = () => { dialogues++; return false; };
    app.localStorage.setItem('contrat_rural_user', 'testR1b');
    try {
      await app.loadState();
      assertEq(dialogues, 0, "Aucun dialogue");
      assertEq(app.localStorage.getItem('contrat_rural_unsynced:testR1b:dejaRecu'), null, "Copie identique au serveur retirée");
      assert(app.localStorage.getItem('contrat_rural_unsynced:testR1b:enVol') !== null, "Envoi en cours d'un autre onglet laissé intact");
    } finally { app.fetch = origFetch; app.confirm = origConfirm; nettoyer(app, 'testR1b'); }
  });

  test("[R3] nom local qui ne diffère que par la casse : bascule sur le nom serveur, saisie proposée", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm;
    const serveur = Fixtures.simpleCor();
    const local = Fixtures.simpleCor();
    local.items = [mkItem({ id:'orphelin', item:'Saisie sous « budget »', cout_ht:42, contrat_id:'cor1' })];
    app.localStorage.setItem('contrat_rural_user', 'testr3');
    app.localStorage.setItem('contrat_rural_unsynced:testr3:ongletV', JSON.stringify({ maj:'2026-10-11T08:00:00Z', raison:'session', state:local }));
    let posts = [];
    app.fetch = async (url, opts) => {
      opts = opts || {};
      if (opts.method === 'POST') { posts.push(url); return { ok:true, status:200, json: async () => ({ ok:true, rev:'r2' }) }; }
      if (String(url).includes('user=testr3')) return { ok:false, status:409, json: async () => ({ error:'NameCollision', existing:'TestR3' }) };
      return { ok:true, status:200, headers:{ get: h => h === 'X-State-Rev' ? 'r1' : null }, json: async () => serveur };
    };
    let dialogues = 0; app.confirm = () => { dialogues++; return true; };
    try {
      await app.loadState(); await app.saveToServer();
      assertEq(app.state.ui.userName, 'TestR3', "Nom exact du serveur");
      assertEq(app.localStorage.getItem('contrat_rural_user'), 'TestR3', "Mémorisé");
      assertEq(app.modeSecours, null, "Pas de faux mode « serveur injoignable »");
      assertEq(dialogues, 1, "La saisie orpheline est proposée");
      assert(posts.length >= 1 && posts[0].includes('user=TestR3'), "Envoyée sous le nom exact");
    } finally {
      app.fetch = origFetch; app.confirm = origConfirm;
      nettoyer(app, 'testr3'); nettoyer(app, 'TestR3');
    }
  });

  test("[R4/R5] reprise : rien pendant un chargement, une seule à la fois (un seul dialogue)", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm;
    const serveur = Fixtures.simpleCor();
    const db = mockServeur(app, { rev:'r0', data:serveur });
    const local = Fixtures.simpleCor(); local.items = [mkItem({ id:'loc', cout_ht:1, contrat_id:'cor1' })];
    let dialogues = 0; app.confirm = () => { dialogues++; return true; };
    try {
      setState(local); app.state.ui.userName = 'testR45';
      app.serverRev = null; app.modeSecours = 'cache'; app.conflitServeur = false;
      app.ecrireCopieNonEnvoyee('chargement');
      app.chargementEnCours = true;
      await app.reprendreSynchro();
      assertEq(db.gets, 0, "Aucune reprise pendant un chargement");
      app.chargementEnCours = false;
      await Promise.all([app.reprendreSynchro(), app.reprendreSynchro()]);   // focus + online
      assertEq(db.gets, 1, "Un seul rechargement");
      assertEq(dialogues, 1, "Un seul dialogue");
    } finally { app.fetch = origFetch; app.confirm = origConfirm; nettoyer(app, 'testR45'); }
  });

  test("[R6] écriture préalable : la saisie est copiée avant même la réponse du serveur", async () => {
    const app = getApp();
    const origFetch = app.fetch;
    let libere; const attente = new Promise(r => { libere = r; });
    app.fetch = async (u, o) => { await attente; return { ok:true, status:200, json: async () => ({ ok:true, rev:'r1' }) }; };
    setState(Fixtures.simpleCor()); app.state.ui.userName = 'testR6';
    app.serverRev = 'r0'; app.conflitServeur = false; app.modeSecours = null; app.nonSynchro = false;
    try {
      app.saveState();
      assertEq(cles(app, 'contrat_rural_unsynced:testR6:').length, 1, "Copie présente pendant l'envoi (onglet fermé, plantage…)");
      libere(); await app.saveToServer();
      assertEq(cles(app, 'contrat_rural_unsynced:testR6:').length, 0, "Retirée une fois le serveur confirmé");
    } finally { app.fetch = origFetch; nettoyer(app, 'testR6'); }
  });

  test("[R7] onglet fermé pendant un envoi qui a abouti : pas de faux dialogue, même si la version a avancé depuis", async () => {
    const app = getApp();
    const origFetch = app.fetch, origConfirm = app.confirm;
    // Le serveur a reçu l'envoi « e-123 » de l'onglet fermé, puis un autre élu a continué (« e-456 »)
    const serveur = Fixtures.simpleCor();
    serveur.items = [mkItem({ id:'A', cout_ht:1, contrat_id:'cor1' }), mkItem({ id:'C', item:'Travail C', cout_ht:2, contrat_id:'cor1' })];
    serveur.journalEnvois = ['e-123', 'e-456'];
    mockServeur(app, { rev:'r5', data:serveur });
    const copieA = Fixtures.simpleCor();
    copieA.items = [mkItem({ id:'A', cout_ht:1, contrat_id:'cor1' })];
    app.localStorage.setItem('contrat_rural_unsynced:testR7:ongletFerme', JSON.stringify({ maj:'2026-10-11T08:00:00Z', raison:'envoi', envoiId:'e-123', state:copieA }));
    let dialogues = 0; app.confirm = () => { dialogues++; return true; };
    app.localStorage.setItem('contrat_rural_user', 'testR7');
    try {
      await app.loadState();
      assertEq(dialogues, 0, "Aucun dialogue : l'envoi figure dans le journal du serveur");
      assert(app.state.items.some(i => i.id === 'C'), "Le travail de l'autre élu est affiché, pas écrasé");
      assertEq(app.localStorage.getItem('contrat_rural_unsynced:testR7:ongletFerme'), null, "Copie retirée");
    } finally { app.fetch = origFetch; app.confirm = origConfirm; nettoyer(app, 'testR7'); }
  });

  test("[R7b] chaque envoi réussi ajoute son identifiant au journal de l'état", async () => {
    const app = getApp();
    const origFetch = app.fetch;
    const db = mockServeur(app, { rev:'r0', data:null });
    setState(Fixtures.simpleCor()); app.state.ui.userName = 'testR7b'; app.state.journalEnvois = ['ancien'];
    app.serverRev = 'r0'; app.conflitServeur = false; app.modeSecours = null;
    try {
      await app.saveToServer();
      const j = db.data.journalEnvois;
      assertEq(j.length, 2, "Journal transmis");
      assertEq(j[0], 'ancien', "Historique conservé");
      assertEq(app.state.journalEnvois[1], j[1], "État local à jour");
    } finally { app.fetch = origFetch; nettoyer(app, 'testR7b'); }
  });

  test("[R8] copies de secours : la purge retire les plus anciennes (ordre chronologique, pas alphabétique)", () => {
    const app = getApp();
    app.state.ui.userName = 'testR8';
    const avant = ['Zeta:2026-10-01T00-00-00-000:a', 'Mid:2026-10-02T00-00-00-000:b', 'Alpha:2026-10-03T00-00-00-000:c']
      .map(k => 'contrat_rural_secours:' + k);
    avant.forEach(k => app.localStorage.setItem(k, '{}'));
    try {
      app.liberePlaceLocale && (() => {
        // Pas de cache d'autre version à sacrifier : on purge les copies de secours
        const caches = cles(app, 'contrat_rural_state:').filter(c => c !== 'contrat_rural_state:testR8');
        const sauve = caches.map(c => [c, app.localStorage.getItem(c)]);
        caches.forEach(c => app.localStorage.removeItem(c));
        app.liberePlaceLocale();
        sauve.forEach(([c, v]) => app.localStorage.setItem(c, v));
      })();
      assert(app.localStorage.getItem(avant[2]) !== null, "La plus récente (Alpha, 03/10) est gardée");
      assertEq(app.localStorage.getItem(avant[0]), null, "La plus ancienne (Zeta, 01/10) est retirée");
    } finally { avant.forEach(k => app.localStorage.removeItem(k)); app.state.ui.userName = ''; }
  });

  test("[R9] import d'un fichier : le journal des envois de la version est conservé", () => {
    const app = getApp();
    setState(Fixtures.simpleCor()); app.state.journalEnvois = ['a1', 'a2'];
    const origConfirm = app.confirm, origAlert = app.alert, origSave = app.saveToServer;
    app.confirm = () => true; app.alert = () => {}; app.saveToServer = async () => true;
    const fichier = Fixtures.simpleCor(); fichier.journalEnvois = ['f1'];
    const origFR = app.FileReader;
    app.FileReader = function(){ this.readAsText = () => this.onload({ target:{ result: JSON.stringify(fichier) } }); };
    try {
      app.importJSON({ target:{ files:[{ name:'x.json' }], value:'' } });
      assertDeepEq(app.state.journalEnvois, ['a1', 'a2', 'f1'], "Journaux fusionnés");
    } finally { app.FileReader = origFR; app.confirm = origConfirm; app.alert = origAlert; app.saveToServer = origSave; app.remplacementChoisi = false; }
  });
});
