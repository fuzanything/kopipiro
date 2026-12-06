<?php
// XLSX tanpa Composer: paket ZIP tanpa kompresi dengan XML OpenXML.
require __DIR__.'/bootstrap.php';
requireRole('owner');
function xml(string $s): string { return htmlspecialchars(preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',$s)??'',ENT_XML1|ENT_QUOTES,'UTF-8'); }
function zipFiles(array $files): string {
    $data=''; $central=''; $count=0;
    foreach ($files as $name=>$body) {
        $offset=strlen($data); $crc=crc32($body); $len=strlen($body); $nl=strlen($name);
        $data.=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$len,$len,$nl,0).$name.$body;
        $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$len,$len,$nl,0,0,0,0,0,$offset).$name;
        $count++;
    }
    return $data.$central.pack('VvvvvVVv',0x06054b50,0,0,$count,$count,strlen($central),strlen($data),0);
}
$orders=$db->query('SELECT o.*,u.name cashier_name FROM orders o JOIN users u ON u.id=o.cashier_id ORDER BY o.id DESC')->fetchAll();
$rows=[['ID','Tanggal','Customer','Kasir','Subtotal (Rp)','Diskon (Rp)','Total (Rp)','Status']];
foreach ($orders as $o) $rows[]=[(int)$o['id'],$o['created_at'],$o['customer_name'],$o['cashier_name'],(int)$o['subtotal'],(int)$o['discount'],(int)$o['total'],statusLabel($o['status'])];
$sheet='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="10" customWidth="1"/><col min="2" max="8" width="23" customWidth="1"/></cols><sheetData>';
foreach ($rows as $i=>$row) { $r=$i+1; $sheet.='<row r="'.$r.'">'; foreach ($row as $j=>$value) { $cell=chr(65+$j).$r; $sheet.=is_int($value)?'<c r="'.$cell.'"><v>'.$value.'</v></c>':'<c r="'.$cell.'" t="inlineStr"><is><t xml:space="preserve">'.xml((string)$value).'</t></is></c>'; } $sheet.='</row>'; }
$sheet.='</sheetData></worksheet>';
$files=[
'[Content_Types].xml'=>'<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
'_rels/.rels'=>'<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
'xl/workbook.xml'=>'<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Pesanan" sheetId="1" r:id="rId1"/></sheets></workbook>',
'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
'xl/worksheets/sheet1.xml'=>$sheet];
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="kopipiro-orders-'.date('Y-m-d').'.xlsx"');
header('Cache-Control: no-store'); echo zipFiles($files);
