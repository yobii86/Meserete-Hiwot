import paramiko

ssh = paramiko.SSHClient()
ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
ssh.connect('hersolan.pro', port=22, username='hersolot', password='v:89]yYLi:7t7O0E)0*')
sql = "SELECT id, platform, version_name, version_code, min_supported_code, is_mandatory, is_published, file_size, LEFT(sha256, 16) as sha_prefix FROM app_releases WHERE platform='android' ORDER BY version_code DESC LIMIT 5;"
stdin, stdout, stderr = ssh.exec_command(f'mysql -u hersolot_yoni -pKAS@wifi1 hersolot_appdb -e "{sql}"')
print("--- app_releases table ---")
print(stdout.read().decode('utf-8'))

# Check backup files
stdin, stdout, stderr = ssh.exec_command('ls -lht /home/hersolot/backups/ | head -n 6')
print("--- latest server backups ---")
print(stdout.read().decode('utf-8'))

ssh.close()
