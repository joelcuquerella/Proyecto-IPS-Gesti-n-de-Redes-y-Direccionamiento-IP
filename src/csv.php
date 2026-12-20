<?php
declare(strict_types=1);
require_once __DIR__.'/inventory.php';
function csv_columns(string $kind):array {
    return match($kind){
        'vlans'=>['name','tag'],
        'networks'=>['name','cidr','vlan_tag'],
        'devices'=>['name','ip','network_cidr','notes'],
        default=>throw new InvalidArgumentException('Tipo no válido.')
    };
}
function csv_cell(mixed $value):string {
    $s=(string)$value;
    // Spreadsheet formula mitigation; exported dangerous text stays literal.
    return preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/',$s)?"'".$s:$s;
}
function export_csv(PDO $db,string $kind,$out):void {
    $cols=csv_columns($kind);
    $sql=match($kind){
        'vlans'=>'SELECT name,tag FROM vlans ORDER BY tag',
        'networks'=>'SELECT n.name,n.cidr,v.tag AS vlan_tag FROM networks n LEFT JOIN vlans v ON v.id=n.vlan_id ORDER BY n.id',
        'devices'=>'SELECT d.name,d.ip,n.cidr AS network_cidr,d.notes FROM devices d JOIN networks n ON n.id=d.network_id ORDER BY d.id'
    };
    fputcsv($out,$cols,',','"','');
    foreach(rows($db,$sql) as $row) fputcsv($out,array_map(fn($c)=>csv_cell($row[$c]??''),$cols),',','"','');
}
function import_csv(PDO $db,string $kind,$in):int {
    $cols=csv_columns($kind);
    $header=fgetcsv($in,0,',','"','');
    if($header) $header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]??'');
    if($header!==$cols) throw new InvalidArgumentException('Cabecera esperada: '.implode(',',$cols));
    $count=0;
    while(($line=fgetcsv($in,0,',','"',''))!==false) {
        if($line===[null]) continue;
        if(++$count>1000) throw new InvalidArgumentException('Máximo 1.000 filas por archivo.');
        if(count($line)!==count($cols)) throw new InvalidArgumentException("Fila $count: columnas incorrectas.");
        $row=array_combine($cols,$line);
        try {
            if($kind==='networks' && $row['vlan_tag']!=='') {
                $v=rows($db,'SELECT id FROM vlans WHERE tag=?',[positive_id($row['vlan_tag'])]);
                if(!$v) throw new InvalidArgumentException('VLAN inexistente.');
                $row['vlan_id']=$v[0]['id'];
            }
            if($kind==='devices') {
                $cidr=parse_cidr($row['network_cidr'])['cidr'];
                $n=rows($db,'SELECT id FROM networks WHERE cidr=?',[$cidr]);
                if(!$n) throw new InvalidArgumentException('Red inexistente.');
                $row['network_id']=$n[0]['id'];
            }
            save_inventory($db,$kind,$row);
        } catch(InvalidArgumentException $e){throw new InvalidArgumentException("Fila $count: ".$e->getMessage());}
    }
    if($count===0) throw new InvalidArgumentException('El CSV no contiene registros.');
    return $count;
}
