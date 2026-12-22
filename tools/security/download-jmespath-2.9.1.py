import urllib.request,json,zipfile,io,subprocess,re,hashlib
from pathlib import Path
base=Path('/srv/moodleead/imports/security-20261211/jmespath-2.9.1');base.mkdir(mode=0o700,exist_ok=True)
r=json.load(urllib.request.urlopen('https://packagist.org/packages/mtdowling/jmespath.php.json',timeout=20))
p=r['package']['versions']['2.9.1']
assert p['dist']['url'].startswith('https://api.github.com/repos/jmespath/jmespath.php/zipball/')
data=urllib.request.urlopen(urllib.request.Request(p['dist']['url'],headers={'User-Agent':'Portal-EAD-security-audit'}),timeout=30).read()
assert hashlib.sha256(data).hexdigest()=='b289950e26dfbf0c9b9223edc036d5fb16ba48b128c349f1c489f8c1b5d4713b','Unexpected archive hash; review the official package before proceeding'
(base/'package.zip').write_bytes(data);(base/'package.json').write_text(json.dumps(p,indent=2))
print(json.dumps({'version':p['version'],'reference':p['dist']['reference'],'sha256':hashlib.sha256(data).hexdigest()}))
z=zipfile.ZipFile(io.BytesIO(data));prefix=z.namelist()[0].split('/')[0]+'/'
for member in z.infolist():
 rel=member.filename[len(prefix):]
 if not rel.startswith('src/') or member.is_dir():continue
 path=Path(rel);assert not path.is_absolute() and '..' not in path.parts
 target=base/path;target.parent.mkdir(parents=True,exist_ok=True);target.write_bytes(z.read(member))
# Download only. Validate in staging and use apply-jmespath.py after successful checks.
