<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require_once dirname(__DIR__).'/backend/Actions.php';
require_once __DIR__.'/_launcher.php';
$db=envValue('DB_NAME');
test_guard([$db]);
$pass=0;$fail=0;
function checkSoa(bool $ok,string $label): void {
  global $pass,$fail;
  if($ok){$pass++;echo "PASS $label\n";}else{$fail++;echo "FAIL $label\n";}
}
function rejectedSoa(callable $fn,int $code,string $label): void {
  try{$fn();checkSoa(false,$label);}
  catch(BusinessRuleException $e){checkSoa($e->httpStatus===$code,$label);}
}
try {
  test_recreate($db);$p=db();
  test_import($p,test_sql('database/schema.sql'));
  $extension=test_sql('database/extension.sql');
  $extension=preg_replace('/ALTER TABLE users\\s+ADD COLUMN dispatcher_truck_type VARCHAR\\(25\\).*?;/is','',$extension);
  $extension=preg_replace('/ALTER TABLE users ADD COLUMN dispatcher_truck_types JSON NULL AFTER dispatcher_truck_type\\s*;/is','',$extension);
  test_import($p,$extension);
  $p->exec("CREATE TABLE IF NOT EXISTS schema_migrations (id VARCHAR(80) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
  test_import($p,test_sql('database/migrations/2026-11-20_03_diesel_po_soa_workflow.sql'));
  Actions::load('Purchasing');
  $makeUser=static function(string $role)use($p):array{
    $id=insert($p,'users',['username'=>'soa_'.$role,'email'=>$role.'@example.test',
      'password_hash'=>'inactive','full_name'=>strtoupper($role),'role'=>$role]);
    return ['id'=>$id,'role'=>$role,'full_name'=>$role];
  };
  $finance=$makeUser('finance');$ops=$makeUser('operations_head');$billing=$makeUser('billing');
  $client=insert($p,'clients',['company_name'=>'Fuel SOA Fixture Client','status'=>'Active','created_by'=>$ops['id']]);
  $trip=insert($p,'trips',['trip_ref'=>'SOA-TRIP-1','intake_source'=>'Operations Head',
    'created_by'=>$ops['id'],'client_id'=>$client,'truck_type'=>'Wing Van',
    'pickup_point'=>'Warehouse','delivery_point'=>'Depot',
    'scheduled_at'=>date('Y-m-d H:i:s'),'status'=>'Completed']);
  $fund=insert($p,'fund_requests',['fund_ref'=>'SOA-FUND-1','trip_id'=>$trip,
    'amount'=>'100','requested_by'=>$ops['id'],'status'=>'Released']);
  $po=insert($p,'diesel_purchase_orders',['fund_request_id'=>$fund,
    'trip_id'=>$trip,'po_number'=>'0021','status'=>'Awaiting SOA']);
  insert($p,'documents',['category'=>'Supplier SOA','entity_type'=>'trip','entity_id'=>$trip,
    'original_filename'=>'supplier-soa.pdf','storage_name'=>'fuelsoa_'.bin2hex(random_bytes(5)).'.pdf',
    'mime_type'=>'application/pdf','byte_size'=>124,'uploaded_by'=>$finance['id']]);
  $row=fn()=>one($p,'SELECT * FROM diesel_purchase_orders WHERE id=?',[$po]);
  rejectedSoa(fn()=>Purchasing::action($billing,'diesel_soa_attach',['po_id'=>$po]),403,
    'Only Finance can record trip SOA for Fuel PO');
  $record=Purchasing::action($finance,'diesel_soa_attach',['po_id'=>$po]);
  checkSoa($row()['status']==='SOA Received','Existing trip SOA can be recorded without duplicate upload');
  checkSoa((int)one($p,"SELECT COUNT(*) AS n FROM documents WHERE entity_type='trip' AND entity_id=? AND category='Supplier SOA'",[$trip])['n']===1,
    'Using existing SOA creates no duplicate documents');
  rejectedSoa(fn()=>Purchasing::action($finance,'diesel_soa_match',
    ['po_id'=>$po,'decision'=>'mismatch','notes'=>'']),400,'Mismatch requires comparison notes');
  checkSoa($row()['status']==='SOA Received','Rejected mismatch without notes keeps status unchanged');
  rejectedSoa(fn()=>Purchasing::action($ops,'diesel_soa_match',
    ['po_id'=>$po,'decision'=>'mismatch','notes'=>'Liters differ']),403,'Operations Head cannot mark SOA matched');
  Purchasing::action($finance,'diesel_soa_match',
    ['po_id'=>$po,'decision'=>'mismatch','notes'=>'Supplier invoice liters exceed approved PO']);
  checkSoa($row()['status']==='Discrepancy','Mismatch records discrepancy for Finance review');
  checkSoa(str_contains((string)$row()['verification_notes'],'liters'),'Discrepancy explanation is retained');
  checkSoa((int)one($p,"SELECT COUNT(*) AS n FROM notifications WHERE category='Diesel PO / SOA mismatch'")['n']===1,
    'Operations Head notified of mismatch');
  Purchasing::action($finance,'diesel_soa_match',
    ['po_id'=>$po,'decision'=>'match','notes'=>'Corrected SOA matches PO']);
  checkSoa($row()['status']==='Verified','Finance can resolve a discrepancy after SOA correction');
  rejectedSoa(fn()=>Purchasing::action($finance,'diesel_soa_match',
    ['po_id'=>$po,'decision'=>'mismatch','notes'=>'Reopen']),409,'Verified PO cannot be revised without new review workflow');
  checkSoa((int)one($p,'SELECT COUNT(*) AS n FROM disbursements')['n']===0,
    'SOA filing and matching never records a cash disbursement');
  checkSoa((int)one($p,'SELECT COUNT(*) AS n FROM expenses')['n']===0,
    'SOA matching does not create an accounting expense');
} catch(Throwable $e){checkSoa(false,get_class($e).': '.$e->getMessage());}
echo "RESULT: $pass passed, $fail failed\n";
exit($fail?1:0);
