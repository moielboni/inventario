<?php
// public/api/settings.php - guardar settings y logo
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';
ensure_auth(); require_admin();

if($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Método no permitido']);
$token = $_POST['csrf_token'] ?? '';
if(!verify_csrf($token)) json_response(['success'=>false,'message'=>'CSRF inválido']);

$allowed = ['company_name','company_address','company_phone','company_email','tax_percent','currency_symbol','currency_position','profit_margin_percent'];
try{
    $pdo->beginTransaction();
    foreach($allowed as $k){
        if(isset($_POST[$k])){
            $v = trim($_POST[$k]);
            $ins = $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)');
            $ins->execute([$k, $v]);
        }
    }

    // manejar logo
    if(!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE){
        $file = $_FILES['logo'];
        if($file['error'] !== UPLOAD_ERR_OK) throw new Exception('Error al subir archivo');
        if($file['size'] > 2 * 1024 * 1024) throw new Exception('Archivo demasiado grande');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $ext = '';
        if($mime === 'image/png') $ext = 'png';
        elseif($mime === 'image/jpeg') $ext = 'jpg';
        else throw new Exception('Tipo de archivo no permitido');

        $name = 'logo_' . time() . '.' . $ext;
        $dest = __DIR__ . '/../uploads/' . $name;
        if(!move_uploaded_file($file['tmp_name'], $dest)) throw new Exception('No se pudo mover el archivo');

        // borrar logo anterior si existe
        $s = $pdo->prepare('SELECT value FROM settings WHERE `key` = ? LIMIT 1');
        $s->execute(['company_logo']);
        $old = $s->fetchColumn();
        if($old && file_exists(__DIR__ . '/../uploads/' . $old)) @unlink(__DIR__ . '/../uploads/' . $old);

        $ins = $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)');
        $ins->execute(['company_logo', $name]);

        // Calcular color dominante del logo (no promedio) y guardarlo
        try {
            $src = $dest; // ruta del archivo subido
            $img = null;
            if($ext === 'png') { $img = @imagecreatefrompng($src); }
            elseif($ext === 'jpg') { $img = @imagecreatefromjpeg($src); }
            if($img){
                $w = imagesx($img); $h = imagesy($img);
                if($w > 0 && $h > 0){
                    // Reducir tamaño para muestreo
                    $sw = 32; $sh = 32;
                    $sample = imagecreatetruecolor($sw,$sh);
                    imagealphablending($sample, false); imagesavealpha($sample, true);
                    imagecopyresampled($sample, $img, 0,0,0,0, $sw,$sh, $w,$h);
                    // Histograma por bins RGB (8 niveles por canal = 512 bins)
                    $bins = [];
                    $sum = [];
                    for($y=0;$y<$sh;$y++){
                        for($x=0;$x<$sw;$x++){
                            $rgb = imagecolorat($sample,$x,$y);
                            $colors = imagecolorsforindex($sample,$rgb);
                            $a = (int)$colors['alpha']; // 0 opaco, 127 transparente
                            if($a > 100) continue; // ignorar muy transparentes
                            $r = (int)$colors['red']; $g = (int)$colors['green']; $b = (int)$colors['blue'];
                            // filtrar casi blancos o casi negros y colores muy poco saturados
                            $maxc = max($r,$g,$b); $minc = min($r,$g,$b);
                            $delta = $maxc - $minc; $sat = ($maxc==0)?0:($delta/$maxc);
                            $val = $maxc/255.0;
                            if($sat < 0.25) continue; // poca saturación
                            if($val > 0.98 || $val < 0.08) continue; // muy claro u oscuro
                            $qr = intdiv($r,32); $qg = intdiv($g,32); $qb = intdiv($b,32);
                            $key = ($qr<<6) | ($qg<<3) | $qb; // 0..511
                            if(!isset($bins[$key])){ $bins[$key]=0; $sum[$key]=[0,0,0]; }
                            $bins[$key]++;
                            $sum[$key][0]+=$r; $sum[$key][1]+=$g; $sum[$key][2]+=$b;
                        }
                    }
                    $hex = null;
                    if(!empty($bins)){
                        arsort($bins);
                        $bestKey = array_key_first($bins);
                        $count = $bins[$bestKey];
                        $sr = $sum[$bestKey][0]; $sg = $sum[$bestKey][1]; $sb = $sum[$bestKey][2];
                        $r = (int)round($sr / $count); $g = (int)round($sg / $count); $b = (int)round($sb / $count);
                        $hex = sprintf('#%02x%02x%02x', $r, $g, $b);
                    } else {
                        // Fallback: promedio simple si no hubo bins
                        $thumb = imagecreatetruecolor(1,1);
                        imagecopyresampled($thumb, $img, 0,0,0,0, 1,1, $w,$h);
                        $rgb = imagecolorat($thumb, 0,0);
                        $c = imagecolorsforindex($thumb,$rgb);
                        $hex = sprintf('#%02x%02x%02x', (int)$c['red'], (int)$c['green'], (int)$c['blue']);
                        imagedestroy($thumb);
                    }
                    imagedestroy($sample);
                    imagedestroy($img);
                    if($hex){
                        $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)')
                            ->execute(['theme_primary_color', $hex]);
                    }
                } else { if($img) imagedestroy($img); }
            }
        } catch (Throwable $te) { /* ignorar errores de procesamiento de imagen */ }
    }

    $pdo->commit();
    json_response(['success'=>true,'message'=>'Configuración guardada']);
} catch (Exception $e){
    if($pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message'=>$e->getMessage()]);
}
