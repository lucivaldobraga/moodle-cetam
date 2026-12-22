import subprocess,json,re
from pathlib import Path
base=Path('/srv/moodleead/imports/security-20261211/jmespath-2.9.1')
meta=json.loads((base/'package.json').read_text());assert meta['version']=='2.9.1' and meta['dist']['reference']=='9c208ba27ae7d90853c288b3795d6702eb251d34'
def get(path):return subprocess.check_output(['docker','exec','moodleead-moodle-1','cat',path],text=True)
lock=json.loads(get('/var/www/html/composer.lock'))
for i,p in enumerate(lock['packages']):
 if p['name']=='mtdowling/jmespath.php':
  lock['packages'][i]={k:v for k,v in meta.items() if k in ['name','version','source','dist','require','require-dev','autoload','autoload-dev','license','authors','description','homepage','keywords','support','funding','type','time','bin','conflict','provide','replace','suggest','extra']};break
else:raise RuntimeError('Package not found')
(base/'composer.lock').write_text(json.dumps(lock,indent=4,ensure_ascii=False)+'\n')
xml=get('/var/www/html/public/lib/thirdpartylibs.xml')
xml,n=re.subn(r'(<location>jmespath</location>.*?<version>)[^<]+(</version>)',lambda m:m[1]+'2.9.1'+m[2],xml,count=1,flags=re.S);assert n==1
(base/'thirdpartylibs.xml').write_text(xml)
backup=Path('/srv/moodleead/backups/security-20261211/jmespath-before.tgz')
if backup.exists():raise RuntimeError('Backup already exists; preserve it and review before reapplying')
with backup.open('wb') as f:subprocess.run(['docker','exec','moodleead-moodle-1','tar','-czf','-','-C','/var/www/html','composer.lock','public/lib/jmespath','public/lib/thirdpartylibs.xml'],stdout=f,check=True)
backup.chmod(0o600)
for source,target in [(base/'src','/var/www/html/public/lib/jmespath/'),(base/'composer.lock','/var/www/html/composer.lock'),(base/'thirdpartylibs.xml','/var/www/html/public/lib/thirdpartylibs.xml')]:
 subprocess.run(['docker','cp',str(source),'moodleead-moodle-1:'+target],check=True)
subprocess.run(['docker','exec','-e','SECURITY_TEST_ROOT=/var/www/html','-u','www-data','moodleead-moodle-1','php','/tmp/security-test-jmespath.php'],check=True)
subprocess.run(['docker','exec','-u','www-data','moodleead-moodle-1','php','/var/www/html/admin/cli/purge_caches.php'],check=True)
print('PASS production JMESPath 2.9.1 applied; lock and third-party metadata updated')
