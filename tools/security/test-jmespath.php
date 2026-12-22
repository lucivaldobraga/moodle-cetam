<?php
define('CLI_SCRIPT',true);require getenv('SECURITY_TEST_ROOT').'/config.php';
$dir=make_request_directory();$ast=new \JmesPath\AstRuntime();$compiled=new \JmesPath\CompilerRuntime($dir);
$cases=[['length(@)',[1,2,3],3],["contains(@, 'b')",['a','b','c'],true],['items[*].name',['items'=>[['name'=>'a'],['name'=>'b']]],['a','b']]];
foreach($cases as [$expr,$input,$expected]){if($ast($expr,$input)!==$expected||$compiled($expr,$input)!==$expected)throw new RuntimeException('Runtime compatibility failed');}
foreach(["'not_a_function'(@)",chr(96).'"not_a_function"'.chr(96).'(@)'] as $expr){$rejected=false;try{$compiled($expr,[]);}catch(\JmesPath\SyntaxErrorException $e){$rejected=true;}if(!$rejected)throw new RuntimeException('Non-identifier function name accepted');}
if(\JmesPath\CompilerRuntime::CACHE_VERSION!==5)throw new RuntimeException('Compiled cache version not upgraded');
echo "PASS patched JMESPath, interpreter/compiler compatibility and invalid-callee rejection\n";
