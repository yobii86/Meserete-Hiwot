import paramiko
import sys

if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8', errors='replace')

ssh = paramiko.SSHClient()
ssh.set_missing_host_key_policy(paramiko.AutoAddPolicy())
ssh.connect('hersolan.pro', port=22, username='hersolot', password='v:89]yYLi:7t7O0E)0*')

php_code = (
    "$exists = DB::table('app_releases')->where('platform', 'android')->where('version_code', 29)->first(); "
    "if ($exists) { "
    "  DB::table('app_releases')->where('id', $exists->id)->update(["
    "    'version_name' => '1.5.3', "
    "    'file_path' => 'private/releases/release-1.5.3-29.apk', "
    "    'file_size' => 129619545, "
    "    'sha256' => 'c313e6607fb145cfe7073fedd09d6fa5f57080d411628c83786b78d600bdcf50', "
    "    'release_notes' => 'Education Attendance Unification, Library Management, Education Administration, and Performance Fixes.', "
    "    'min_supported_code' => 26, "
    "    'is_mandatory' => 0, "
    "    'is_published' => 1 "
    "  ]); "
    "  echo 'UPDATED_29'; "
    "} else { "
    "  DB::table('app_releases')->insert(["
    "    'platform' => 'android', "
    "    'version_name' => '1.5.3', "
    "    'version_code' => 29, "
    "    'file_path' => 'private/releases/release-1.5.3-29.apk', "
    "    'file_size' => 129619545, "
    "    'sha256' => 'c313e6607fb145cfe7073fedd09d6fa5f57080d411628c83786b78d600bdcf50', "
    "    'release_notes' => 'Education Attendance Unification, Library Management, Education Administration, and Performance Fixes.', "
    "    'min_supported_code' => 26, "
    "    'is_mandatory' => 0, "
    "    'is_published' => 1, "
    "    'download_count' => 0, "
    "    'created_by' => 1, "
    "    'created_at' => now() "
    "  ]); "
    "  echo 'INSERTED_29'; "
    "}"
)

# Escape single quotes and double quotes for bash
escaped_code = php_code.replace("'", "\\'")
cmd = f"php /home/hersolot/app.hersolan.pro/artisan tinker --execute='{escaped_code}'"

stdin, stdout, stderr = ssh.exec_command(cmd)
print('RESULT:', stdout.read().decode('utf-8'))
err = stderr.read().decode('utf-8')
if err:
    print('ERR:', err)

# Check latest record
cmd2 = "php /home/hersolot/app.hersolan.pro/artisan tinker --execute='echo json_encode(DB::table(\\'app_releases\\')->where(\\'platform\\', \\'android\\')->orderByDesc(\\'version_code\\')->first());'"
stdin, stdout, stderr = ssh.exec_command(cmd2)
print('LATEST:', stdout.read().decode('utf-8'))

ssh.close()
