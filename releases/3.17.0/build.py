#!/usr/bin/env python3
"""Rebuild the HTML export version from the unchanged 3.16.0 archive and a reviewable patch."""
from pathlib import Path
import hashlib
import subprocess
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parents[2]
VERSION = '3.17.0'
BASE_SHA = 'f63de48a3dc39d3182d0aad738d20408493ffcce17cebccd1b0877ee4fa9e15a'
base = ROOT / 'corbuilder-3.16.0.zip'
if hashlib.sha256(base.read_bytes()).hexdigest() != BASE_SHA:
    raise SystemExit('The 3.16.0 base archive has changed.')
with tempfile.TemporaryDirectory(prefix='corbuilder-build-') as tmp:
    temp = Path(tmp)
    with zipfile.ZipFile(base) as archive:
        archive.extractall(temp)
    subprocess.run(['patch', '--batch', '-p1', '-i', str(Path(__file__).with_name('theme.patch'))], cwd=temp, check=True)
    target = ROOT / f'corbuilder-{VERSION}.zip'
    with zipfile.ZipFile(target, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for path in sorted((temp / 'corbuilder').rglob('*')):
            if not path.is_file():
                continue
            info = zipfile.ZipInfo(path.relative_to(temp).as_posix(), (2026, 12, 23, 12, 0, 0))
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o100644 << 16
            archive.writestr(info, path.read_bytes(), compresslevel=9)
    sha = hashlib.sha256(target.read_bytes()).hexdigest()
    target.with_suffix('.sha256').write_text(f'{sha}  {target.name}\n')
    print(f'{target.name}: {target.stat().st_size} bytes, sha256 {sha}')
