import paramiko
import sys

if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8', errors='replace')
if hasattr(sys.stderr, 'reconfigure'):
    sys.stderr.reconfigure(encoding='utf-8', errors='replace')

ssh = paramiko.SSHClient()
ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
ssh.connect('hersolan.pro', port=22, username='hersolot', password='v:89]yYLi:7t7O0E)0*')

def run_cmd(cmd):
    print(f"\n--- Running: {cmd} ---")
    stdin, stdout, stderr = ssh.exec_command(f"cd /home/hersolot/app.hersolan.pro && {cmd}")
    out = stdout.read().decode('utf-8', errors='replace')
    err = stderr.read().decode('utf-8', errors='replace')
    if out:
        print("STDOUT:\n" + out.strip())
    if err:
        print("STDERR:\n" + err.strip())

run_cmd('php artisan tinker --execute="echo \'sinksar_daily count: \' . DB::table(\'sinksar_daily\')->count() . PHP_EOL . \'sinksar_narratives count: \' . DB::table(\'sinksar_narratives\')->count() . PHP_EOL;"')
run_cmd('php artisan tinker --execute="echo json_encode(DB::table(\'sinksar_narratives\')->limit(3)->get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;"')

ssh.close()
