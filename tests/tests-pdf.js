/* ===================================================================
 * Tests documents PDF (audit 2026-10-11) — on inspecte le flux PDF brut
 * produit par jsPDF (non compressé par défaut).
 * =================================================================== */

suite("Documents PDF", () => {

  // Texte imprimé dans le flux PDF (police WinAnsi, chaînes entre parenthèses)
  function textePDF(doc){ return doc.output(); }

  function fixtureDossier(){
    const s = Fixtures.simpleCor();
    s.items = [mkItem({ id:'p1', item:'Exemple de travaux', cout_ht:80000, contrat_id:'cor1', annee_depense:2027,
                        localisation:{adresse:'1 place', parcelle_cadastrale:'AB 123'} })];
    s.items[0].objectifs_besoins = 'Mettre hors d’eau';   // mkItem ne reprend pas ce champ
    s.contrats[0].engagements = { duree_3ans:true, frais_fonctionnement:false };
    s.contrats[0].date_deliberation_cor = '2026-03-15';
    return s;
  }

  test("[P1] montants ≥ 1 000 € lisibles (pas de « 80 /000 »)", () => {
    const app = getApp();
    setState(fixtureDossier());
    const out = textePDF(app.buildDossierPDF('cor1'));
    assert(out.includes('80 000'), "Le montant 80 000 doit apparaître avec une espace normale");
    assert(!/\d \/\d{3}/.test(out), "Aucun « / » parasite entre les milliers");
    const ccpl = textePDF(app.buildCourrierCCPL('cor1'));
    assert(ccpl.includes('80 000'), "Courrier CCPL lisible");
    const ddfip = textePDF(app.buildCourrierDDFiP('cor1'));
    assert(ddfip.includes('80 000'), "Courrier DDFiP lisible");
  });

  test("[P2] engagements : case cochée et case vide distinguables", () => {
    const app = getApp();
    setState(fixtureDossier());
    const out = textePDF(app.buildDossierPDF('cor1'));
    assert(out.includes('[X] R'), "Engagement pris imprimé « [X] »");
    assert(out.includes('[ ] P'), "Engagement non pris imprimé « [ ] »");
  });

  test("[P3] section 4 limitée au contrat du dossier", () => {
    const app = getApp();
    const s = fixtureDossier();
    s.contrats.push({ id:'cor2', nom:'CoR 2', couleur:'#1565c0', annee_debut:2030, annee_fin:2033, plafond:500000, taux:0.70 });
    s.items.push(mkItem({ id:'p2', item:'Autre contrat', cout_ht:400000, contrat_id:'cor2', annee_depense:2031 }));
    setState(s);
    const out = textePDF(app.buildDossierPDF('cor1'));
    assert(out.includes('56 000'), "Subvention du CoR 1 seul (80 000 × 70 %)");
    assert(!out.includes('336 000'), "La subvention du CoR 2 n'est pas additionnée");
  });

  test("[P4] texte long : aucune ligne perdue en bas de page", () => {
    const app = getApp();
    const s = fixtureDossier();
    s.commune.presentation_generale = Array.from({length:150}, (_, i) => `LIGNE${i+1}FIN`).join('\n');
    setState(s);
    const doc = app.buildDossierPDF('cor1');
    const out = textePDF(doc);
    const manquantes = [];
    for (let i = 1; i <= 150; i++) if (!out.includes(`LIGNE${i}FIN`)) manquantes.push(i);
    assertEq(manquantes.length, 0, "Toutes les lignes sont imprimées");
    assert(doc.getNumberOfPages() >= 8, "Le paragraphe continue sur plusieurs pages");
  });

  test("[P5] dates au format français et champs de la fiche exportés", () => {
    const app = getApp();
    setState(fixtureDossier());
    const out = textePDF(app.buildDossierPDF('cor1'));
    assert(out.includes('15/03/2026'), "Date de délibération JJ/MM/AAAA");
    assert(!out.includes('2026-03-15'), "Plus de date ISO");
    assert(out.includes('AB 123'), "Parcelle cadastrale exportée");
    assert(out.includes('Mettre hors'), "Objectifs et besoins exportés");
  });

  test("[P6] pdfTexte retire les caractères hors police au lieu de corrompre la ligne", () => {
    const app = getApp();
    assertEq(app.pdfTexte('12 345 €'), '12 345 €', "Espace fine → espace");
    assertEq(app.pdfTexte('☑ ok ☐'), '[X] ok [ ]', "Cases");
    assertEq(app.pdfTexte('Façade 🏛️ — œuvre'), 'Façade  — œuvre', "Émoji retiré, accents et œ conservés");
  });
});
