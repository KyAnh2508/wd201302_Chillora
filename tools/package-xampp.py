#!/usr/bin/env python3
"""[GD3-45] Kỳ Anh: đóng gói file được Git theo dõi, loại dữ liệu riêng và tài liệu sơ đồ."""
import argparse
import datetime
import hashlib
import json
from pathlib import Path
import subprocess
import zipfile

ROOT = Path(__file__).resolve().parent.parent
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--output', type=Path, help='File ZIP mới; mặc định trong backups/releases/')
args = parser.parse_args()
revision = subprocess.check_output(['git', 'rev-parse', '--short', 'HEAD'], cwd=ROOT, text=True).strip()
output = args.output or ROOT / 'backups' / 'releases' / ('Chillora-XAMPP-' + revision + '.zip')
output = output.resolve()
if output.exists():
    parser.error('File đích đã tồn tại. Chọn tên khác để giữ bản trước.')
files = subprocess.check_output(['git', 'ls-files', '-z'], cwd=ROOT).decode().split('\0')
manifest = {}
output.parent.mkdir(parents=True, exist_ok=True)
with zipfile.ZipFile(output, 'x', compression=zipfile.ZIP_DEFLATED) as archive:
    for name in sorted(filter(None, files)):
        parts = Path(name).parts
        if (any(part in {'.git', 'backups', 'tai-lieu-so-do', 'node_modules', 'vendor', 'storage', '__pycache__'} for part in parts)
                or name.startswith(('assets/uploads/', 'docs/ke-hoach/'))
                or name == 'app/config.php' or any(part.startswith('.env') for part in parts)
                or name.endswith(('.drawio', '.log', '.xlsx', '.zip', '.pyc'))):
            continue
        source = ROOT / name
        if source.is_symlink() or not source.is_file():
            continue
        data = source.read_bytes()
        archive.writestr('Chillora/' + name, data)
        manifest[name] = hashlib.sha256(data).hexdigest()
    archive.writestr('Chillora/PACKAGE-MANIFEST.json', json.dumps({
        'commit': revision,
        'createdUTC': datetime.datetime.now(datetime.timezone.utc).isoformat(),
        'filesSHA256': manifest,
        'configuration': 'app/config.example.php; không có cấu hình hoặc dữ liệu máy cá nhân',
    }, ensure_ascii=False, indent=2))
print(str(output))
print(str(len(manifest)) + ' file; ' + str(output.stat().st_size) + ' byte')
