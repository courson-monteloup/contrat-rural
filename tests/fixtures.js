/* ===================================================================
 * Fixtures — états state pré-construits pour les tests.
 * Chaque fixture est une fonction qui retourne un nouvel objet,
 * pour éviter toute mutation partagée entre tests.
 * =================================================================== */

const ANNEES_TEST = [2026,2027,2028,2029,2030,2031,2032,2033];

function defaultParametres(overrides){
  return {
    taux_fctva: 0.16404,
    taux_tva_defaut: 0.20,
    tresorerie_initiale: 0,
    dette_existante: Object.fromEntries(ANNEES_TEST.map(a => [a, 0])),
    engagements: {},
    ...(overrides||{})
  };
}

function defaultCommune(overrides){
  return {
    nom: "Test-Commune", code_postal: "00000", code_insee: "00000",
    departement: "Essonne", region: "Île-de-France",
    epci: "EPCI Test", population: 0, superficie_km2: 0,
    presentation_generale: "", contexte_territorial: "",
    documents_urbanisme: {type:"",date_approbation:"",en_revision:false},
    maire: {nom:"",prenom:"",courriel:"",telephone:""},
    adresse_mairie: {voie:"",cp:"",ville:""},
    ...(overrides||{})
  };
}

function defaultVirements(){
  return Object.fromEntries(ANNEES_TEST.map(a => [a, 0]));
}

function defaultUi(){
  return { planSubvDeploye: false, userName: '', dossierContratId: 'cor1' };
}

// Item minimal valide (champs requis par DEFAULT_ITEM_FIELDS)
function mkItem(o){
  return {
    id: o.id || 'i' + Math.random().toString(36).slice(2,8),
    categorie: o.categorie || 'Routes',
    item: o.item ?? 'Item test',
    cout_ht: o.cout_ht ?? 0,
    annee_depense: o.annee_depense ?? 2027,
    contrat_id: o.contrat_id ?? null,
    annee_subvention_cor: o.annee_subvention_cor ?? null,
    acompte_pct: o.acompte_pct ?? 0,
    annee_acompte: o.annee_acompte ?? null,
    fctva: o.fctva ?? true,
    statut: o.statut || 'à valider',
    notes: o.notes || '',
    taux_tva: o.taux_tva ?? null,
    description_technique: o.description_technique || '',
    objectifs_besoins: '',
    insertion_paysage_urbanisme: '',
    performance_energetique: {niveau_vise:"",isolation:"",chauffage:"",enr:""},
    acces_abords: '',
    niveau_etudes: o.niveau_etudes || '',
    echeancier_phases: o.echeancier_phases || [],
    cout_fonctionnement_annuel: o.cout_fonctionnement_annuel ?? null,
    detail_fonctionnement: '',
    localisation: o.localisation || {adresse:'',parcelle_cadastrale:'',latitude:null,longitude:null},
    contexte_abf: !!o.contexte_abf,
    zone_protegee: '',
    photos: o.photos || [],
    devis: o.devis || [],
    pieces_jointes: [],
    date_premier_contrat_prestataire: '',
    travaux_demarres: false,
    sans_emprise_physique: !!o.sans_emprise_physique,
    actif: o.actif !== false  // true par défaut
  };
}

function mkContrat(o){
  return {
    id: o.id || 'cor1',
    nom: o.nom || 'CoR 1',
    couleur: o.couleur || '#2e7d32',
    annee_debut: o.annee_debut ?? 2026,
    annee_fin: o.annee_fin ?? 2031,
    plafond: o.plafond ?? 500000,
    taux: o.taux ?? 0.70,
    enjeux_strategiques: o.enjeux_strategiques || '',
    date_deliberation_cor: o.date_deliberation_cor || '',
    numero_deliberation_cor: o.numero_deliberation_cor || ''
  };
}

function mkEmprunt(o){
  return {
    id: o.id || 'em' + Math.random().toString(36).slice(2,5),
    nom: o.nom || 'Emprunt test',
    montant: o.montant ?? 100000,
    annee_souscription: o.annee_souscription ?? 2026,
    mois_souscription: o.mois_souscription ?? 1,
    duree_ans: o.duree_ans ?? 10,
    taux: o.taux ?? 3.0,
    type: o.type || 'annuites_constantes',
    differe_ans: o.differe_ans ?? 0
  };
}

// =========================================================================
// Fixtures principales
// =========================================================================

const Fixtures = {
  // État vide : pas de contrat, pas d'item
  empty(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [],
      parametres: defaultParametres(),
      categories: ["Routes","Mairie divers"],
      items: [],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // 1 contrat CoR 1 (plafond 500k, taux 70%), 3 items HT total 100k
  // Tous TVA 20%, FCTVA activé, dépense 2027, subvention 2028
  simpleCor(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [mkContrat({id:'cor1', plafond:500000, taux:0.70})],
      parametres: defaultParametres(),
      categories: ["Routes"],
      items: [
        mkItem({id:'i1', cout_ht:30000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'}),
        mkItem({id:'i2', cout_ht:50000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'}),
        mkItem({id:'i3', cout_ht:20000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'})
      ],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // 1 contrat CoR 1 (plafond 500k, taux 70%), items HT total 620k
  // → assiette > plafond, écrêtage proratisé
  plafondDepasse(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [mkContrat({id:'cor1', plafond:500000, taux:0.70})],
      parametres: defaultParametres(),
      categories: ["Routes"],
      items: [
        mkItem({id:'i1', cout_ht:200000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'}),
        mkItem({id:'i2', cout_ht:300000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'}),
        mkItem({id:'i3', cout_ht:120000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'})
      ],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // 2 contrats CoR 1 et CoR 2, items répartis
  multiContrat(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [
        mkContrat({id:'cor1', nom:'CoR 1', plafond:500000, taux:0.70, annee_debut:2026, annee_fin:2031}),
        mkContrat({id:'cor2', nom:'CoR 2', plafond:300000, taux:0.50, annee_debut:2030, annee_fin:2033})
      ],
      parametres: defaultParametres(),
      categories: ["Routes","École bâtiment"],
      items: [
        mkItem({id:'i1', cout_ht:100000, contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028'}),
        mkItem({id:'i2', cout_ht:200000, contrat_id:'cor1', annee_depense:2028, annee_subvention_cor:'2029'}),
        mkItem({id:'i3', cout_ht:80000,  contrat_id:'cor2', annee_depense:2030, annee_subvention_cor:'2031'}),
        mkItem({id:'i4', cout_ht:60000,  contrat_id:null,   annee_depense:2029}) // Hors CoR
      ],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // Item avec acompte 30% versé en 2027, solde en 2029
  acompte(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [mkContrat({id:'cor1', plafond:500000, taux:0.70})],
      parametres: defaultParametres(),
      categories: ["Routes"],
      items: [
        mkItem({id:'i1', cout_ht:100000, contrat_id:'cor1',
                annee_depense:2027, annee_subvention_cor:'2029',
                acompte_pct:30, annee_acompte:'2027'})
      ],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // Item en dépense 2033 (FCTVA en 2034, hors horizon)
  fctva2033(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [],
      parametres: defaultParametres(),
      categories: ["Routes"],
      items: [
        mkItem({id:'i1', cout_ht:100000, contrat_id:null,
                annee_depense:2033, fctva:true})
      ],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // 3 emprunts : annuités constantes, amortissement constant, avec différé
  emprunts(){
    return {
      version: "3.0",
      commune: defaultCommune(),
      contrats: [],
      parametres: defaultParametres(),
      categories: [],
      items: [],
      emprunts: [
        mkEmprunt({id:'e1', nom:'Annuités constantes', montant:100000,
                   annee_souscription:2026, mois_souscription:1,
                   duree_ans:10, taux:3.0, type:'annuites_constantes', differe_ans:0}),
        mkEmprunt({id:'e2', nom:'Amortissement constant', montant:100000,
                   annee_souscription:2026, mois_souscription:1,
                   duree_ans:10, taux:3.0, type:'amortissement_constant', differe_ans:0}),
        mkEmprunt({id:'e3', nom:'Avec différé', montant:50000,
                   annee_souscription:2026, mois_souscription:1,
                   duree_ans:5, taux:4.0, type:'annuites_constantes', differe_ans:2})
      ],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  },

  // Item complet (tous critères remplis) pour calcItemCompletude
  itemComplet(){
    return mkItem({
      id:'ic1', item:'Item complet', cout_ht:50000,
      contrat_id:'cor1', annee_depense:2027, annee_subvention_cor:'2028',
      description_technique:'Description technique détaillée des travaux',
      echeancier_phases:[{label:'Études', debut:'01/2027', fin:'06/2027', montant:5000}],
      cout_fonctionnement_annuel:1000,
      localisation:{adresse:'10 rue Test', parcelle_cadastrale:'A123', latitude:null, longitude:null},
      photos:['photo1.jpg'],
      devis:['devis1.pdf']
    });
  },

  // Item incomplet : cout_fonctionnement_annuel = null (jamais saisi)
  itemSansFonctionnement(){
    return mkItem({
      id:'ins1', item:'Item sans cout fonct', cout_ht:50000,
      contrat_id:'cor1', annee_depense:2027,
      description_technique:'Description',
      echeancier_phases:[{label:'Études', debut:'01/2027', fin:'06/2027', montant:5000}],
      cout_fonctionnement_annuel:null,
      localisation:{adresse:'10 rue Test'},
      photos:['p.jpg'],
      devis:['d.pdf']
    });
  },

  // Item avec cout_fonctionnement_annuel = 0 explicite (saisi par l'utilisateur)
  itemFonctionnementZero(){
    return mkItem({
      id:'iz1', item:'Item cout 0', cout_ht:50000,
      contrat_id:'cor1', annee_depense:2027,
      description_technique:'Description',
      echeancier_phases:[{label:'Études', debut:'01/2027', fin:'06/2027', montant:5000}],
      cout_fonctionnement_annuel:0,
      localisation:{adresse:'10 rue Test'},
      photos:['p.jpg'],
      devis:['d.pdf']
    });
  },

  // État réaliste pour tester calcChecklist
  dossierCor(o){
    o = o || {};
    return {
      version: "3.0",
      commune: defaultCommune({
        nom:'Courson-Monteloup', code_postal:'91680', population:900,
        presentation_generale: o.presentation ?? 'Présentation de la commune',
        maire: {nom:'Dupont', prenom:'Jean', courriel:'', telephone:''},
        ...(o.communeExtra||{})
      }),
      contrats: [mkContrat({id:'cor1', plafond:500000, taux:0.70,
                            date_deliberation_cor: o.dateDeliberation ?? '2026-03-15',
                            numero_deliberation_cor: '2026-001'})],
      parametres: defaultParametres({engagements: o.engagements || {}}),
      categories: ["Routes"],
      items: o.items || [
        mkItem({id:'i1', cout_ht:50000, contrat_id:'cor1',
                annee_depense:2027, annee_subvention_cor:'2028',
                niveau_etudes:'APS',
                description_technique:'Réfection complète',
                echeancier_phases:[{label:'APS', debut:'01/2027', fin:'03/2027', montant:5000}],
                localisation:{adresse:'rue test'},
                photos:['p.jpg'],
                devis:['d.pdf']})
      ],
      emprunts: [],
      virement_fonctionnement: defaultVirements(),
      ui: defaultUi()
    };
  }
};

window.Fixtures = Fixtures;
window.mkItem = mkItem;
window.mkContrat = mkContrat;
window.mkEmprunt = mkEmprunt;
window.ANNEES_TEST = ANNEES_TEST;
