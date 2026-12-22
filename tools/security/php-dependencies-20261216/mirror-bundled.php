<?php
/** Mirror tested Composer packages into Moodle's native fallback paths. CLI only. */
if (PHP_SAPI !== 'cli' || empty($argv[1])) { fwrite(STDERR,"Usage: php mirror-bundled.php /absolute/moodle/root\n"); exit(1); }
$root=realpath($argv[1]);
if (!$root || !is_file($root.'/config.php') || !is_file($root.'/public/lib/thirdpartylibs.xml')) { throw new RuntimeException('Invalid Moodle installation'); }
require $root.'/vendor/autoload.php';
$packages=[
 'aws/aws-sdk-php'=>['src','aws-sdk/src'],
 'firebase/php-jwt'=>['src','php-jwt/src'],
 'guzzlehttp/guzzle'=>['src','guzzlehttp/guzzle/src'],
 'guzzlehttp/promises'=>['src','guzzlehttp/promises/src'],
 'guzzlehttp/psr7'=>['src','guzzlehttp/psr7/src'],
 'mtdowling/jmespath.php'=>['src','jmespath/src'],
 'phpmailer/phpmailer'=>['src','phpmailer/src'],
 'slim/slim'=>['Slim','slim/slim/Slim'],
];
$locked=json_decode(file_get_contents(__DIR__.'/composer.lock'),true,512,JSON_THROW_ON_ERROR);
$expected=array_column($locked['packages'],null,'name');
foreach($expected as $name=>$package) {
 if (!Composer\InstalledVersions::isInstalled($name) || Composer\InstalledVersions::getPrettyVersion($name)!==$package['version']) throw new RuntimeException('Installed version differs from tested lock: '.$name);
}
$xml=simplexml_load_file($root.'/public/lib/thirdpartylibs.xml');
foreach($packages as $name=>[$subdir,$destination]) {
 $source=Composer\InstalledVersions::getInstallPath($name).'/'.$subdir;
 $target=$root.'/public/lib/'.$destination;
 if (!is_dir($source)||!is_dir($target)) throw new RuntimeException('Missing source or native destination: '.$name);
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $file) {
  if($file->isLink())throw new RuntimeException('Unexpected symlink in source');
  $dest=$target.substr($file->getPathname(),strlen($source));
  if($file->isDir()){if(!is_dir($dest))mkdir($dest,0755,true);}else if(!copy($file->getPathname(),$dest))throw new RuntimeException('Copy failed');
 }
 echo $name.' '.$expected[$name]['version'].PHP_EOL;
}
foreach($xml->library as $library)foreach($expected as $package){
 $repo=rtrim(preg_replace('/\.git$/','',(string)$library->repository),'/');
 $source=rtrim(preg_replace('/\.git$/','',$package['source']['url']??''),'/');
 if($repo!==''&&$repo===$source)$library->version=ltrim($package['version'],'v');
}
if(!$xml->asXML($root.'/public/lib/thirdpartylibs.xml'))throw new RuntimeException('Metadata write failed');
