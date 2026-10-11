/* ===================================================================
 * Tests persistance multi-utilisateurs
 * Régression : au reload, state.ui.userName doit être restauré depuis
 * localStorage AVANT loadFromServer, sinon on récupère state.json
 * partagé au lieu de state_<nom>.json.
 * =================================================================== */

suite("Persistance userName (multi-utilisateurs)", () => {

  test("loadState restaure userName depuis localStorage avant loadFromServer", async () => {
    const app = getApp();
    // Reset
    app.state.ui.userName = '';
    app.localStorage.setItem('contrat_rural_user', 'dupont');

    // Stub loadFromServer pour capturer la valeur de userName au moment de l'appel
    const orig = app.loadFromServer;
    let capturedUser = null;
    app.loadFromServer = async function(){
      capturedUser = app.state.ui.userName;
      return null; // pas de data → loadState tombera sur le fallback localStorage
    };

    try {
      await app.loadState();
      assertEq(capturedUser, 'dupont',
        "userName doit être 'dupont' au moment où loadFromServer est appelé");
    } finally {
      app.loadFromServer = orig;
      app.localStorage.removeItem('contrat_rural_user');
      app.state.ui.userName = '';
    }
  });

  test("loadState : userParam() renvoie ?user=<nom> après restauration", async () => {
    const app = getApp();
    app.state.ui.userName = '';
    app.localStorage.setItem('contrat_rural_user', 'alice');

    const orig = app.loadFromServer;
    let capturedParam = null;
    app.loadFromServer = async function(){
      // userParam est une closure interne — on reconstruit la même logique
      capturedParam = `?user=${encodeURIComponent(app.state.ui.userName||'')}`;
      return null;
    };

    try {
      await app.loadState();
      assertEq(capturedParam, '?user=alice',
        "L'URL serveur doit cibler state_alice.json, pas state.json");
    } finally {
      app.loadFromServer = orig;
      app.localStorage.removeItem('contrat_rural_user');
      app.state.ui.userName = '';
    }
  });

  test("loadState sans userName en localStorage : reste sur fichier partagé", async () => {
    const app = getApp();
    app.state.ui.userName = '';
    app.localStorage.removeItem('contrat_rural_user');

    const orig = app.loadFromServer;
    let capturedUser = null;
    app.loadFromServer = async function(){
      capturedUser = app.state.ui.userName;
      return null;
    };

    try {
      await app.loadState();
      assertEq(capturedUser, '',
        "Sans userName persisté, l'app cible le fichier partagé (state.json)");
    } finally {
      app.loadFromServer = orig;
    }
  });

  test("applyMigrated n'écrase JAMAIS userName depuis le fichier serveur", () => {
    const app = getApp();
    app.state.ui.userName = '';  // démarrage type navigation privée
    // Simule un fichier serveur pollué par une ancienne version (userName dedans)
    const migrated = {
      commune: app.state.commune,
      contrats: app.state.contrats,
      parametres: app.state.parametres,
      items: [],
      categories: app.state.categories,
      emprunts: [],
      virement_fonctionnement: app.state.virement_fonctionnement,
      ui: { planSubvDeploye:false, userName:'fantome-precedent', dossierContratId:'cor1' }
    };
    app.applyMigrated(migrated);
    assertEq(app.state.ui.userName, '',
      "userName du fichier serveur doit être ignoré (identité client uniquement)");
    // Vérifie que les autres champs ui sont bien copiés
    assertEq(app.state.ui.dossierContratId, 'cor1',
      "Les autres champs ui restent appliqués");
  });

  test("saveToServer ne sérialise PAS le userName dans le payload", async () => {
    const app = getApp();
    app.state.ui.userName = 'camille';
    app.serverRev = 'rev-x';        // version chargée (sinon aucune écriture serveur)
    app.conflitServeur = false;
    let capturedBody = null;
    const origFetch = app.fetch || window.fetch;
    // Stub fetch sur la fenêtre de l'iframe
    app.fetch = async function(url, opts){
      if(opts && opts.method === 'POST'){
        capturedBody = JSON.parse(opts.body);
      }
      return { ok:true, json: async()=>({}) };
    };
    try {
      await app.saveToServer();
      assert(capturedBody !== null, "saveToServer doit envoyer un POST");
      assertEq(capturedBody.ui.userName, undefined,
        "Le payload envoyé au serveur ne doit PAS contenir ui.userName");
    } finally {
      app.fetch = origFetch;
      app.state.ui.userName = '';
      app.serverRev = null;
    }
  });

});
