<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
$root = dirname(__DIR__);
if (!is_file($root.'/.env')) { fwrite(STDERR,"Copy .env.example to .env and configure the NEW database first.\n"); exit(1); }
require $root.'/backend/bootstrap.php';
require __DIR__.'/lib/migration_sql.php';
require __DIR__.'/_password_prompt.php';
$created = false;
try {
    if (PHP_VERSION_ID < 80200 || !extension_loaded('pdo_mysql') || !extension_loaded('mbstring') || !extension_loaded('fileinfo')) throw new RuntimeException('PHP 8.2+, pdo_mysql, mbstring and fileinfo required.');
    if (!in_array(envValue('APP_ENV'), ['development','local','test'], true) || !in_array(envValue('DB_HOST'), ['127.0.0.1','localhost','::1'], true)) throw new RuntimeException('Local installation only.');
    $name = envValue('DB_NAME');
    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name) || in_array(strtolower($name), ['mysql','sys','information_schema','performance_schema'], true)) throw new RuntimeException('Invalid database name.');
    if (($argv[1] ?? '') !== '--confirm-new='.$name || count($argv) !== 2) throw new RuntimeException('Usage: php scripts/install_local.php --confirm-new='.$name);
    $p = new PDO('mysql:host='.envValue('DB_HOST').';port='.envValue('DB_PORT','3306').';charset=utf8mb4',envValue('DB_USER'),envValue('DB_PASS'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $q=$p->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?'); $q->execute([$name]);
    if ($q->fetchColumn()) throw new RuntimeException('Database already exists. Choose a different unused database name. Existing databases are never overwritten.');
    $files = [$root.'/database/schema.sql',$root.'/database/extension.sql'];
    $migrations=glob($root.'/database/migrations/*.sql'); sort($migrations,SORT_STRING);
    $files=array_merge($files,$migrations);
    $parsed=[];
    foreach($files as $file) {
        $sql=file_get_contents($file);
        if ($sql===false || !($parsed[$file]=migrationSqlStatements($sql))) throw new RuntimeException('Unreadable or empty SQL: '.basename($file));
    }
    foreach(['private','backups'] as $dir) if (!is_writable($root.'/storage/'.$dir)) throw new RuntimeException('Storage not writable: '.$dir);
    echo "Choose a password for the ten local accounts (not for production).\n";
    $password=askNewPassword();
    if(strlen($password)>PASSWORD_MAX_BYTES) throw new RuntimeException('Password too long.');
    $p->exec('CREATE DATABASE '.chr(96).$name.chr(96).' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $created=true;
    $p->exec('USE '.chr(96).$name.chr(96));
    $p->exec("SET time_zone = '+08:00'");
    // MariaDB uses DROP CONSTRAINT rather than MySQL's DROP CHECK.
    $maria=stripos((string)$p->query('SELECT VERSION()')->fetchColumn(),'MariaDB')!==false;
    foreach($files as $file) {
        $id=basename($file,'.sql');
        $migration=in_array($file,$migrations,true);
        if($migration) {
            $q=$p->prepare('SELECT COUNT(*) FROM schema_migrations WHERE id=?'); $q->execute([$id]);
            if($q->fetchColumn()) continue;
        }
        echo 'Applying '.basename($file)."\n";
        foreach($parsed[$file] as $statement) {
            if($maria) $statement=preg_replace('/\bDROP CHECK\b/i','DROP CONSTRAINT',$statement);
            $p->exec($statement);
        }
        if($migration) { $q=$p->prepare('INSERT IGNORE INTO schema_migrations(id) VALUES (?)'); $q->execute([$id]); }
    }
    $accounts=[
      ['admin','admin','Head Management',null],
      ['opehead','operations_head','Operations Head',null],
      ['containerday','container_wingvan_dispatcher','Container Day','Day'],
      ['containernight','container_wingvan_dispatcher','Container Night','Night'],
      ['carday','car_carrier_dispatcher','Car Carrier Day','Day'],
      ['carnight','car_carrier_dispatcher','Car Carrier Night','Night'],
      ['motorpool','motorpool','Motorpool',null],
      ['purchasing','purchasing','Purchasing',null],
      ['finance','finance','Finance',null],
      ['billing','billing','Billing',null]
    ];
    $p->beginTransaction();
    $q=$p->prepare('INSERT INTO users(username,email,password_hash,full_name,role,shift,must_change_password,active) VALUES(?,?,?,?,?,?,0,1)');
    foreach($accounts as [$user,$role,$label,$shift]) {
        $q->execute([$user,$user.'@example.invalid',password_hash($password,PASSWORD_DEFAULT),$label,$role,$shift]);
        audit($p,null,'Access','user '.$p->lastInsertId(),'account created from local installer',$user.' / '.$role);
    }
    $p->commit();
    echo "Database and ten accounts created. Run scripts/preflight.php and scripts/migrate.php --status before login.\n";
} catch(Throwable $e) {
    if(isset($p)&&$p->inTransaction()) $p->rollBack();
    fwrite(STDERR,"Installation stopped: ".$e->getMessage()."\n");
    if($created) fwrite(STDERR,"New database may be partially initialized. Inspect it; installer will not overwrite it. Choose another unused database name for a retry.\n");
    exit(1);
}
