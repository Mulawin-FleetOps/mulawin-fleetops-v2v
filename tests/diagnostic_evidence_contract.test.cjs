'use strict';
const fs = require('node:fs');
const assert = require('node:assert/strict');
const src = fs.readFileSync('public/assets/js/modules/administration/oversight.js','utf8');
assert.match(src,/const findings = \[\]/);
assert.match(src,/const finding = \(title, observed, evidence, investigate/);
assert.match(src,/const diagnosisHtml = diagnostic/);
assert.match(src,/Recorded evidence:/);
assert.match(src,/Next investigation:/);
assert.match(src,/not confirmed root causes/);
assert.match(src,/No supported diagnostic finding from the currently selected records/);
assert.match(src,/metricHtml \+ diagnosisHtml \+ visuals/);
for(const title of [
  'Most recorded incident type','Incident repair evidence gap',
  'Repeated maintenance records','Recorded downtime concentration',
  'Receivables timing','Largest payable due-date group',
  'Repeated part releases','Parts consumption cost concentration'
]) assert.ok(src.includes("finding('"+title+"'"), 'Missing evidence-backed finding: '+title);
assert.match(src,/The grouping is not proof of cash shortage/);
assert.match(src,/A repeated record does not prove the same defect recurred/);
assert.match(src,/Missing links cannot establish whether a repair was unnecessary or unrecorded/);
assert.match(src,/if\s*\(diagnostic\)/);
console.log('PASS: all four Diagnostic Analytics topics include evidence, measured findings, limitations and investigations');
