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
const backend = fs.readFileSync('backend/Modules/Administration/Oversight.php','utf8');
for (const name of ['maintenanceDiagnosis','inventoryDiagnosis','financeDiagnosis'])
  assert.ok(backend.includes("'"+name+"'") || backend.includes("['"+name+"']"),
    'Missing read-only diagnostic evidence '+name);
assert.match(backend,/mx\.incident_id=i\.id AND mx\.trip_id=t\.id/);
assert.match(backend,/m\.repair_performed/);
assert.match(backend,/sm\.maintenance_job_id/);
assert.match(backend,/sm\.reference_type='part_request'/);
assert.match(backend,/previous_amount/);
assert.match(backend,/current_amount/);
assert.match(backend,/\$days = \(int\)/);
for (const label of [
  'Incident assessment · ', 'Recorded maintenance problem · ',
  'Recorded expense change against previous period',
  'Parts issued against recorded maintenance',
  'Issued parts linked to maintenance / requests',
  'Expense category contributions to period change'
]) assert.ok(src.includes(label), 'Missing concrete diagnostic analysis: '+label);
assert.match(src,/job\.repair_performed/);
assert.match(src,/row\.repair_problem/);
assert.match(src,/sample\.job_ref/);
assert.match(src,/fdiag\.periods/);
assert.match(src,/No supported diagnostic finding/);
console.log('PASS: diagnostic panels investigate source-linked recorded problems, repairs, expense variance and parts release evidence');
console.log('PASS: all four Diagnostic Analytics topics include evidence, measured findings, limitations and investigations');
