<?php
declare(strict_types=1);
require_once __DIR__.'/../src/db.php';
if(PHP_SAPI!=='cli') exit(1);
[$script,$command,$username,$role]=array_pad($argv,4,'');
if(!in_array($command,['create','reset','disable'],true) || !preg_match('/^[A-Za-z0-9._-]{3,80}$/D',$username)) {
    fwrite(STDERR,"Usage: php bin/user.php create USER admin|viewer; reset USER; disable USER\n"); exit(1);
}
$db=get_connection();
if($command==='disable') {
    $q=$db->prepare('UPDATE users SET enabled=0,auth_version=auth_version+1 WHERE username=?');$q->execute([$username]);echo "Account disabled.\n";exit;
}
if($command==='create' && !in_array($role,['admin','viewer'],true)) {fwrite(STDERR,"Invalid role.\n");exit(1);}
fwrite(STDERR,'Password (12–72 bytes): ');
$tty=stream_isatty(STDIN);
if($tty) system('stty -echo');
try {$password=rtrim((string)fgets(STDIN),"\r\n");}
finally {if($tty) {system('stty echo');fwrite(STDERR,"\n");}}
if(strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) {fwrite(STDERR,"Invalid password length or character.\n");exit(1);}
$hash=password_hash($password,PASSWORD_DEFAULT);
if($command==='create') {
    $q=$db->prepare('INSERT INTO users (username,password_hash,role) VALUES (?,?,?)');
    $q->execute([$username,$hash,$role]);
} else {
    $q=$db->prepare('UPDATE users SET password_hash=?,failed_attempts=0,locked_until=NULL,auth_version=auth_version+1 WHERE username=?');
    $q->execute([$hash,$username]);
}
echo "Account saved.\n";
