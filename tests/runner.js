/* ===================================================================
 * Micro test runner — pas de dépendance, exécution dans le navigateur
 * =================================================================== */

const TestRunner = (function(){
  const suites = [];
  let currentSuite = null;
  let appWindow = null;

  function suite(name, fn){
    const s = { name, tests: [] };
    suites.push(s);
    currentSuite = s;
    try { fn(); } catch(e){ console.error(`Suite "${name}" failed to register:`, e); }
    currentSuite = null;
  }

  function test(name, fn){
    if(!currentSuite){ throw new Error(`test("${name}") doit être dans un suite()`); }
    currentSuite.tests.push({ name, fn, status: 'pending', error: null });
  }

  function setAppWindow(w){ appWindow = w; }
  function getApp(){ return appWindow; }

  // Remplace l'état du contrat_rural.html par une fixture
  function setState(fixture){
    if(!appWindow) throw new Error("App window pas encore chargée");
    // Mutation directe — on remplace les champs un par un pour préserver les références
    const s = appWindow.state;
    Object.keys(fixture).forEach(k => { s[k] = fixture[k]; });
  }

  // Helpers assertions
  function fail(msg){ throw new Error(msg); }

  function assert(cond, msg){
    if(!cond) fail(msg || "assertion échouée");
  }

  function assertEq(actual, expected, msg){
    if(actual !== expected){
      fail(`${msg||"assertEq"}\n  attendu: ${JSON.stringify(expected)}\n  reçu:    ${JSON.stringify(actual)}`);
    }
  }

  function assertNear(actual, expected, epsilon, msg){
    epsilon = epsilon ?? 1;
    if(typeof actual !== 'number' || isNaN(actual)){
      fail(`${msg||"assertNear"}\n  attendu nombre près de ${expected}\n  reçu:    ${JSON.stringify(actual)}`);
    }
    if(Math.abs(actual - expected) > epsilon){
      fail(`${msg||"assertNear"}\n  attendu: ${expected} (±${epsilon})\n  reçu:    ${actual}\n  écart:   ${(actual-expected).toFixed(4)}`);
    }
  }

  function assertDeepEq(actual, expected, msg){
    const a = JSON.stringify(actual);
    const b = JSON.stringify(expected);
    if(a !== b){
      fail(`${msg||"assertDeepEq"}\n  attendu: ${b}\n  reçu:    ${a}`);
    }
  }

  // Exécution
  async function run(){
    const summary = document.getElementById('summary');
    const results = document.getElementById('results');
    results.innerHTML = '';
    let totalTests = 0, totalPassed = 0;

    for(const s of suites){
      const suiteDiv = document.createElement('div');
      suiteDiv.className = 'suite';
      const suiteHeader = document.createElement('div');
      suiteHeader.className = 'suite-header';
      suiteDiv.appendChild(suiteHeader);
      const suiteBody = document.createElement('div');
      suiteBody.className = 'suite-body';
      suiteDiv.appendChild(suiteBody);

      let suitePassed = 0;
      for(const t of s.tests){
        totalTests++;
        const testDiv = document.createElement('div');
        testDiv.className = 'test';
        try {
          await t.fn();
          t.status = 'pass';
          suitePassed++;
          totalPassed++;
          testDiv.innerHTML = `<span class="ok">✓</span> ${escapeHtml(t.name)}`;
          testDiv.classList.add('test-pass');
        } catch(e){
          t.status = 'fail';
          t.error = e;
          testDiv.innerHTML = `<span class="ko">✗</span> ${escapeHtml(t.name)}<pre class="error">${escapeHtml(e.message)}</pre>`;
          testDiv.classList.add('test-fail');
        }
        suiteBody.appendChild(testDiv);
      }

      const ok = suitePassed === s.tests.length;
      suiteHeader.innerHTML = `<span class="suite-status ${ok?'ok':'ko'}">${ok?'✓':'✗'}</span> <strong>${escapeHtml(s.name)}</strong> <span class="counter">${suitePassed}/${s.tests.length}</span>`;
      if(!ok) suiteDiv.classList.add('suite-fail');
      else suiteBody.style.display = 'none'; // replié si tout OK
      suiteHeader.onclick = () => {
        suiteBody.style.display = suiteBody.style.display === 'none' ? 'block' : 'none';
      };

      results.appendChild(suiteDiv);
    }

    const pct = totalTests === 0 ? 0 : Math.round(totalPassed/totalTests*100);
    const allOk = totalPassed === totalTests;
    summary.innerHTML = `<div class="big ${allOk?'ok':'ko'}">${allOk?'✓':'✗'} ${totalPassed} / ${totalTests} (${pct}%)</div>`;
    summary.className = allOk ? 'summary ok' : 'summary ko';
  }

  function escapeHtml(s){
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }

  return { suite, test, setAppWindow, getApp, setState,
           assert, assertEq, assertNear, assertDeepEq, run };
})();

// Exposer globalement pour les fichiers tests-*.js
window.suite      = TestRunner.suite;
window.test       = TestRunner.test;
window.setState   = TestRunner.setState;
window.getApp     = TestRunner.getApp;
window.assert     = TestRunner.assert;
window.assertEq   = TestRunner.assertEq;
window.assertNear = TestRunner.assertNear;
window.assertDeepEq = TestRunner.assertDeepEq;
