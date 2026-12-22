"""Run from the repository root, against the exact published archives."""
import hashlib
import json
from pathlib import Path
from zipfile import ZipFile

root = Path(__file__).resolve().parents[2]
version = '4.0.0-beta.1'
new = root / f'corbuilder-{version}.zip'
allowed = {
    'corbuilder/assets/customizer.js', 'corbuilder/assets/section-fields.js',
    'corbuilder/assets/studio.js', 'corbuilder/assets/studio.css',
    'corbuilder/functions.php', 'corbuilder/inc/changelog.php',
    'corbuilder/inc/customizer.php', 'corbuilder/inc/studio.php', 'corbuilder/style.css',
}
with ZipFile(root / 'corbuilder-3.15.2.zip') as old, ZipFile(new) as beta:
    old_files = {n for n in old.namelist() if not n.endswith('/')}
    files = beta.namelist()
    assert len(files) == len(set(files)), 'Duplicate ZIP entries'
    assert all(n.startswith('corbuilder/') and '..' not in n.split('/') for n in files)
    assert old_files.issubset(files), 'An existing file was removed'
    changed = {n for n in files if not n.endswith('/') and (n not in old_files or old.read(n) != beta.read(n))}
    assert changed == allowed, changed ^ allowed
    assert f'Version: {version}' in beta.read('corbuilder/style.css').decode()
    assert f"define( 'CORBUILDER_VERSION', '{version}' )" in beta.read('corbuilder/functions.php').decode()
    assert beta.testzip() is None
manifest = json.loads((root / 'versions.json').read_text())
assert all('-' not in row['version'] for row in manifest['versions']), 'Stable catalogue contains a prerelease'
for row in manifest['versions']:
    assert hashlib.sha256((root / row['file']).read_bytes()).hexdigest() == row['sha256'], row['file']
assert (root / f'corbuilder-{version}.sha256').read_text().split()[0] == hashlib.sha256(new.read_bytes()).hexdigest()
print(f'PASS: beta archive, {len(changed)} expected changed/added theme files, versions and all stable archive hashes')
