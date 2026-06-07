/* ===================================================================
 * Tests emprunts (annuiteConst, annuiteAn, echeancier)
 * =================================================================== */

suite("Emprunts (annuiteConst, annuiteAn, echeancier)", () => {

  test("annuiteConst : taux 0 → m/n", () => {
    setState(Fixtures.empty());
    const a = getApp().annuiteConst(120000, 0, 12);
    assertEq(a, 10000, "120000 / 12 = 10000 par an");
  });

  test("annuiteConst : formule PMT classique (taux 3%, 10 ans, 100k)", () => {
    setState(Fixtures.empty());
    // Formule : m*r / (1 - (1+r)^-n)
    // = 100000 * 0.03 / (1 - (1.03)^-10)
    // ≈ 11723.05
    const a = getApp().annuiteConst(100000, 0.03, 10);
    assertNear(a, 11723.05, 0.1, "Annuité constante ≈ 11723€/an pour 100k à 3% sur 10 ans");
  });

  test("annuiteAn : 0 avant année de souscription", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:50000, annee_souscription:2027,
                            mois_souscription:1, duree_ans:5, taux:3.0,
                            type:'annuites_constantes'});
    assertEq(getApp().annuiteAn(emp, 2026), 0, "Pas d'annuité avant souscription");
  });

  test("annuiteAn : 0 après fin (annee_souscription + différé + duree)", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:50000, annee_souscription:2026,
                            mois_souscription:1, duree_ans:5, taux:3.0,
                            type:'annuites_constantes', differe_ans:0});
    assertEq(getApp().annuiteAn(emp, 2031), 0, "Pas d'annuité après 2026+5=2031");
  });

  test("annuiteAn : année de souscription → fraction (13-mois)/12", () => {
    setState(Fixtures.empty());
    // Souscription août (mois 8) → fraction (13-8)/12 = 5/12 d'année
    const emp = mkEmprunt({montant:100000, annee_souscription:2026,
                            mois_souscription:8, duree_ans:10, taux:3.0,
                            type:'annuites_constantes', differe_ans:0});
    const annuiteFull = 11723.05;
    const annuiteAn = getApp().annuiteAn(emp, 2026);
    assertNear(annuiteAn, annuiteFull * 5/12, 0.5,
      "Première année partielle = annuité × fraction");
  });

  test("annuiteAn : période de différé → intérêts seuls", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:50000, annee_souscription:2026,
                            mois_souscription:1, duree_ans:5, taux:4.0,
                            type:'annuites_constantes', differe_ans:2});
    // Année 2027 (2e année de différé) : intérêts seuls = 50000 × 4% = 2000
    const a = getApp().annuiteAn(emp, 2027);
    assertNear(a, 2000, 0.5, "Pendant le différé : seuls les intérêts sont dus");
  });

  test("annuiteAn : amortissement constant — 1ère annuité", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:100000, annee_souscription:2026,
                            mois_souscription:1, duree_ans:10, taux:3.0,
                            type:'amortissement_constant', differe_ans:0});
    // 1ère annuité : amort = 100000/10 = 10000, intérêts = 100000 × 3% = 3000
    // → total = 13000
    const a = getApp().annuiteAn(emp, 2026);
    assertNear(a, 13000, 0.5, "Année 1 amort constant : 10000 + 3000 = 13000");
  });

  test("annuiteAn : amortissement constant — dernière annuité (intérêts plus faibles)", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:100000, annee_souscription:2026,
                            mois_souscription:1, duree_ans:10, taux:3.0,
                            type:'amortissement_constant', differe_ans:0});
    // Dernière annuité (i=9) : amort = 10000, cap = 100000 - 9×10000 = 10000
    // intérêts = 10000 × 3% = 300 → annuité = 10300
    const a = getApp().annuiteAn(emp, 2035);
    assertNear(a, 10300, 0.5, "Dernière annuité = 10000 + 300 = 10300");
  });

  test("echeancier : somme des amortissements ≈ montant emprunté (annuités constantes)", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:100000, annee_souscription:2026,
                            mois_souscription:1, duree_ans:10, taux:3.0,
                            type:'annuites_constantes', differe_ans:0});
    const rows = getApp().echeancier(emp);
    const totalAmort = rows.reduce((s,r)=>s+r.amort, 0);
    assertNear(totalAmort, 100000, 500,
      "Le capital amorti doit rembourser le montant (tolérance fraction 1ère année)");
  });

  test("echeancier : durée totale = différé + duree_ans", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:50000, annee_souscription:2026,
                            duree_ans:5, taux:3.0, differe_ans:2});
    const rows = getApp().echeancier(emp);
    assertEq(rows.length, 7, "2 ans différé + 5 ans amortissement");
  });

  test("echeancier : pendant le différé, capital restant inchangé", () => {
    setState(Fixtures.empty());
    const emp = mkEmprunt({montant:50000, annee_souscription:2026,
                            duree_ans:5, taux:4.0, differe_ans:2});
    const rows = getApp().echeancier(emp);
    assertEq(rows[0].amort, 0, "Pas d'amortissement en 1ère année différé");
    assertEq(rows[1].amort, 0, "Pas d'amortissement en 2e année différé");
    assertEq(rows[1].capFin, 50000, "Capital intact après le différé");
  });
});
