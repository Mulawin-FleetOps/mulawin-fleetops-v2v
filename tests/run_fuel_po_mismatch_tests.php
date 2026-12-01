<?php
declare(strict_types=1);
require __DIR__.'/_launcher.php';
exit(run_isolated_tests('fuel_po_mismatch_tests.php','mulawin_fuelsoa',['fresh'],'2026-11-20_03_diesel_po_soa_workflow'));
