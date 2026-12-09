import paramiko

SERVER = 'hersolan.pro'
USER = 'hersolot'
PASS = r'v:89]yYLi:7t7O0E)0*'
REMOTE_APP = '/home/hersolot/app.hersolan.pro'

ssh = paramiko.SSHClient()
ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
ssh.connect(SERVER, port=22, username=USER, password=PASS, timeout=30)

php_script = """<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
$kernel->bootstrap();

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

$cols = Schema::getColumnListing('app_releases');
echo json_encode($cols) . "\\n";

$rows = DB::table('app_releases')->orderByDesc('id')->limit(3)->get();
echo json_encode($rows, JSON_PRETTY_PRINT) . "\\n";
"""

sftp = ssh.open_sftp()
with sftp.file(f"{REMOTE_APP}/check_cols.php", 'w') as f:
    f.write(php_script)

stdin, stdout, stderr = ssh.exec_command(f"cd {REMOTE_APP} && php check_cols.php && rm check_cols.php")
print(stdout.read().decode('utf-8', errors='replace'))
print(stderr.read().decode('utf-8', errors='replace'))

ssh.close()
