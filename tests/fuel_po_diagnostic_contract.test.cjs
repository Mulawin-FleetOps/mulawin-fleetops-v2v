'use strict';
const fs=require('node:fs');
const assert=require('node:assert/strict');
const php=fs.readFileSync('backend/Modules/Maintenance/Purchasing.php','utf8');
const js=fs.readFileSync('public/assets/js/modules/maintenance/purchasing.js','utf8');
const backend=fs.readFileSync('backend/Modules/Administration/Oversight.php','utf8');
const diag=fs.readFileSync('public/assets/js/modules/administration/oversight.js','utf8');
for(const phrase of [
  "'diesel_soa_match' => self::dieselSoaMatch($u, $d)",
  "private static function dieselSoaMatch(array $u, array $d)",
  "requireRole($u, 'finance')",
  "choiceField($d,'decision',['match','mismatch'])",
  "'SOA Received','Discrepancy'",
  "must(Files::count($p,'trip',(int)$po['trip_id'],'Supplier SOA')>0",
  "run($p,'UPDATE diesel_purchase_orders SET status=?,verified_by=?,verified_at=NOW(),verification_notes=? WHERE id=?'",
  "if ($status==='Discrepancy') Notify::roles",
  "if (!$existingSoa)",
  "must(!Files::has('supplier_soa')"
]) assert.ok(php.includes(phrase),'Missing protected SOA verification guard: '+phrase);
assert.match(php,/\$decision === 'mismatch'\s*\? field\(\$d,'notes',500\)/);
assert.match(php,/no payment was made/);
for(const phrase of [
 "received:o=>o.status==='SOA Received'",
 "mismatch:o=>o.status==='Discrepancy'",
 "['received','SOA to Review'",
 "['mismatch','Mismatch'",
 "data-soa-review",
 "Purchasing.diesel_soa_match",
 "Purchasing.diesel_soa_attach",
 "options:[['match','Match",
 "['mismatch','Mismatch",
 "notes.required=result.value==='mismatch'"
]) assert.ok(js.includes(phrase),'Missing Fuel PO matching UI contract: '+phrase);
assert.ok(!js.includes("'received','history'].includes(q.po_status)"),'Previously broken missing status filter must be replaced');
assert.match(diag,/supporting \+= reportTable\('Frequently used parts'/);
assert.match(diag,/supporting=reportTable\('Issued parts linked to maintenance \/ requests'/);
assert.match(diag,/diagnosticErrors\.length/);
for (const evidence of ['maintenanceDiagnosis','inventoryDiagnosis','financeDiagnosis','incidentEvidence']) {
  assert.ok(backend.includes(evidence),'Missing diagnostic source '+evidence);
}
console.log('PASS: Fuel PO SOA match/mismatch, authorization, filter, no-payment and diagnostic evidence contracts');
