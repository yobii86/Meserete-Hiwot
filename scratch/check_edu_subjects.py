import paramiko

ssh = paramiko.SSHClient()
ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
ssh.connect('hersolan.pro', port=22, username='hersolot', password=r'v:89]yYLi:7t7O0E)0*')

cmd = """mariadb --default-character-set=utf8mb4 -u hersolot_yoni -p'KAS@wifi1' hersolot_appdb -e "
DESCRIBE edu_subjects;
SELECT id, level_id, name, code, sort_order FROM edu_subjects LIMIT 20;
" """
stdin, stdout, stderr = ssh.exec_command(cmd)
print(stdout.read().decode('utf-8', errors='replace').strip())
ssh.close()
