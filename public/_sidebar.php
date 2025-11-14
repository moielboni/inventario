<?php
// _sidebar.php - Barra lateral compartida
$currentPage = basename($_SERVER['PHP_SELF']);

// Debug temporal: registrar session id y role_name
error_log('SIDEBAR DEBUG - Session ID: ' . session_id());
error_log('SIDEBAR DEBUG - role_name: ' . ($_SESSION['role_name'] ?? 'NULL'));

// obtener logo y nombre de empresa
$stmt = $pdo->prepare('SELECT `key`, `value` FROM settings WHERE `key` IN (?,?,?)');
$stmt->execute(['company_name', 'company_logo', 'theme_primary_color']);
$settings = [];
while($row = $stmt->fetch()) {
    $settings[$row['key']] = $row['value'];
}
$company = $settings['company_name'] ?? 'Mi Empresa';
$logo = $settings['company_logo'] ?? '';
$themeColor = $settings['theme_primary_color'] ?? '';
// Si no hay color de tema pero sí hay logo, intentar calcularlo y guardarlo en caché (derivado del logo)
if(!$themeColor && !empty($logo) && file_exists(__DIR__ . '/uploads/' . $logo)){
    try{
        $path = __DIR__ . '/uploads/' . $logo;
        // Intentar abrir como PNG o JPEG
        $img = @imagecreatefrompng($path);
        if(!$img) $img = @imagecreatefromjpeg($path);
        if($img){
            $w = imagesx($img); $h = imagesy($img);
            if($w>0 && $h>0){
                $sw=32;$sh=32;
                $sample = imagecreatetruecolor($sw,$sh);
                imagealphablending($sample,false); imagesavealpha($sample,true);
                imagecopyresampled($sample,$img,0,0,0,0,$sw,$sh,$w,$h);
                $bins=[]; $sum=[];
                for($y=0;$y<$sh;$y++){
                    for($x=0;$x<$sw;$x++){
                        $rgb = imagecolorat($sample,$x,$y);
                        $c = imagecolorsforindex($sample,$rgb);
                        $a = (int)$c['alpha']; if($a>100) continue; // ignorar muy transparentes
                        $r=(int)$c['red']; $g=(int)$c['green']; $b=(int)$c['blue'];
                        // filtrar colores poco saturados y extremos de brillo
                        $maxc = max($r,$g,$b); $minc = min($r,$g,$b);
                        $delta=$maxc-$minc; $sat = ($maxc==0)?0:($delta/$maxc); $val = $maxc/255.0;
                        if($sat<0.25) continue; if($val>0.98 || $val<0.08) continue;
                        $qr=intdiv($r,32); $qg=intdiv($g,32); $qb=intdiv($b,32);
                        $key = ($qr<<6)|($qg<<3)|$qb;
                        if(!isset($bins[$key])){ $bins[$key]=0; $sum[$key]=[0,0,0]; }
                        $bins[$key]++; $sum[$key][0]+=$r; $sum[$key][1]+=$g; $sum[$key][2]+=$b;
                    }
                }
                if(!empty($bins)){
                    arsort($bins); $bestKey=array_key_first($bins); $count=$bins[$bestKey];
                    $sr=$sum[$bestKey][0];$sg=$sum[$bestKey][1];$sb=$sum[$bestKey][2];
                    $r=(int)round($sr/$count); $g=(int)round($sg/$count); $b=(int)round($sb/$count);
                    $themeColor = sprintf('#%02x%02x%02x',$r,$g,$b);
                } else {
                    // Fallback promedio si no hay bins dominantes
                    $thumb = imagecreatetruecolor(1,1);
                    imagecopyresampled($thumb,$img,0,0,0,0,1,1,$w,$h);
                    $rgb = imagecolorat($thumb,0,0);
                    $c = imagecolorsforindex($thumb,$rgb);
                    $themeColor = sprintf('#%02x%02x%02x',(int)$c['red'],(int)$c['green'],(int)$c['blue']);
                    imagedestroy($thumb);
                }
                imagedestroy($sample); imagedestroy($img);
                if($themeColor){
                    $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)')
                        ->execute(['theme_primary_color', $themeColor]);
                }
            }
        }
    }catch(Throwable $e){ $themeColor = ''; }
}
if(!$themeColor) $themeColor = '#1f2937';
// calcular color de texto por contraste (YIQ)
$hex = ltrim((string)$themeColor, '#');
$softBg = 'rgba(31,41,55,0.10)'; // Fondo suave global por defecto (10% opacidad)
if(strlen($hex) === 6){
    $r = hexdec(substr($hex,0,2));
    $g = hexdec(substr($hex,2,2));
    $b = hexdec(substr($hex,4,2));
    $yiq = (($r*299)+($g*587)+($b*114))/1000;
    $textColor = ($yiq >= 150) ? '#111111' : '#ffffff';
    // Fondo suave: mismo color de la barra lateral con 10% opacidad
    $softBg = sprintf('rgba(%d,%d,%d,0.10)', $r, $g, $b);
} else {
    $textColor = '#ffffff';
}
?>
<button class="sidebar-toggle" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<style>
    /* Tema dinámico global y de la barra lateral */
    :root{ 
        --primary: <?php echo h($themeColor) ?>; 
        --on-primary: <?php echo h($textColor) ?>;
        --primary-soft: <?php echo h($softBg) ?>;
    }
    body{ background: var(--primary-soft); }
    .btn{ background: var(--primary) !important; color: var(--on-primary) !important; }
    .nav-link.active{ background: var(--primary) !important; color: var(--on-primary) !important; }
    .form-control:focus{ border-color: var(--primary) !important; box-shadow: 0 0 0 3px <?php echo h($textColor)==='#ffffff'?'rgba(13,110,253,0.08)':'rgba(0,0,0,0.08)' ?> !important; }
    .sidebar-toggle{ background: var(--primary) !important; color: var(--on-primary) !important; }
    
    /* Estilos para select con color del logo al 10% de opacidad */
    select, 
    select.form-control,
    #modalPaymentMethod,
    #payment_method {
        background: var(--primary-soft) !important;
        border: 1px solid <?php echo h($themeColor) ?> !important;
        color: #333 !important;
        transition: all 0.2s ease;
    }
    select:focus,
    select.form-control:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 3px var(--primary-soft) !important;
        outline: none !important;
    }
    select:hover {
        border-color: var(--primary) !important;
    }
    
    /* Estilos para input de fecha con color del logo al 10% de opacidad */
    input[type="date"],
    input[type="datetime-local"],
    input[type="time"] {
        background: var(--primary-soft) !important;
        border: 1px solid <?php echo h($themeColor) ?> !important;
        color: #333 !important;
        transition: all 0.2s ease;
    }
    input[type="date"]:focus,
    input[type="datetime-local"]:focus,
    input[type="time"]:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 3px var(--primary-soft) !important;
        outline: none !important;
    }
    input[type="date"]:hover,
    input[type="datetime-local"]:hover,
    input[type="time"]:hover {
        border-color: var(--primary) !important;
    }
    
    /* Sidebar */
    .sidebar{ background: <?php echo h($themeColor) ?>; color: <?php echo h($textColor) ?>; }
    .sidebar .nav-link{ color: <?php echo h($textColor) ?>; }
    .sidebar .nav-link i{ color: inherit; }
    .sidebar .nav-link.active{ background: rgba(255,255,255,0.15); border-radius: 6px; }
    .sidebar .company-name{ color: <?php echo h($textColor) ?>; }
    .sidebar .sidebar-header small{ color: <?php echo h($textColor) ?>; opacity: .85; }
    .sidebar .sidebar-toggle{ color: <?php echo h($textColor) ?>; }
    .sidebar .nav-link:hover{ background: rgba(255,255,255,0.08); border-radius:6px; }
    
    /* Hover suave para todas las sugerencias/resultados con el mismo color del sidebar */
    .product-row:hover,
    .client-row:hover { 
      background: <?php echo h($softBg) ?> !important; 
    }
</style>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <?php if(!empty($logo) && file_exists(__DIR__ . '/uploads/' . $logo)): ?>
            <img src="uploads/<?php echo h($logo) ?>" alt="<?php echo h($company) ?>" class="sidebar-logo">
        <?php else: ?>
            <h3 class="company-name"><?php echo htmlspecialchars($company) ?></h3>
        <?php endif; ?>
    </div>

    <nav>
        <ul class="nav-menu">
            <!-- 1. Dashboard -->
            <li class="nav-item">
                <a href="index.php" class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            
            <!-- 2. Punto de Venta -->
            <?php if(check_permission('sales_pos')): ?>
            <li class="nav-item">
                <a href="sales_pos.php" class="nav-link <?php echo $currentPage === 'sales_pos.php' ? 'active' : '' ?>">
                    <i class="bi bi-cart3"></i> Punto de Venta
                </a>
            </li>
            <?php endif; ?>

            <!-- 3. Categorías -->
            <?php if(check_permission('categories')): ?>
            <li class="nav-item">
                <a href="categories.php" class="nav-link <?php echo $currentPage === 'categories.php' ? 'active' : '' ?>">
                    <i class="bi bi-tags"></i> Categorías
                </a>
            </li>
            <?php endif; ?>

            <!-- 4. Proveedores -->
            <?php if(check_permission('suppliers')): ?>
            <li class="nav-item">
                <a href="suppliers.php" class="nav-link <?php echo $currentPage === 'suppliers.php' ? 'active' : '' ?>">
                    <i class="bi bi-truck"></i> Proveedores
                </a>
            </li>
            <?php endif; ?>

            <!-- 5. Productos -->
            <?php if(check_permission('products')): ?>
            <li class="nav-item">
                <a href="products.php" class="nav-link <?php echo $currentPage === 'products.php' ? 'active' : '' ?>">
                    <i class="bi bi-box-seam"></i> Productos
                </a>
            </li>
            <?php endif; ?>

            <!-- 6. Compras -->
            <?php if(check_permission('purchases')): ?>
            <li class="nav-item">
                <a href="purchases.php" class="nav-link <?php echo $currentPage === 'purchases.php' ? 'active' : '' ?>">
                    <i class="bi bi-bag-plus"></i> Compras
                </a>
            </li>
            <?php endif; ?>

            <!-- 7. Egresos -->
            <?php if(check_permission('expenses')): ?>
            <li class="nav-item">
                <a href="expenses.php" class="nav-link <?php echo ($currentPage === 'expenses.php' || $currentPage === 'expense_form.php') ? 'active' : '' ?>">
                    <i class="bi bi-cash-coin"></i> Gastos
                </a>
            </li>
            <?php endif; ?>

            <!-- 8. Clientes -->
            <?php if(check_permission('clients')): ?>
            <li class="nav-item">
                <a href="clients.php" class="nav-link <?php echo $currentPage === 'clients.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i> Clientes
                </a>
            </li>
            <?php endif; ?>

            <!-- 9. Facturas -->
            <?php if(check_permission('sales_pos')): ?>
            <li class="nav-item">
                <a href="invoices.php" class="nav-link <?php echo $currentPage === 'invoices.php' ? 'active' : '' ?>">
                    <i class="bi bi-receipt"></i> Facturas
                </a>
            </li>
            <?php endif; ?>

            <!-- 10. Reportes -->
            <?php if(check_permission('reports')): ?>
            <li class="nav-item">
                <a href="reports.php" class="nav-link <?php echo $currentPage === 'reports.php' ? 'active' : '' ?>">
                    <i class="bi bi-graph-up"></i> Reportes
                </a>
            </li>
            <?php endif; ?>

                <!-- 10.5. Cierre de Caja (solo admin) -->
                <?php if(is_admin()): ?>
                <li class="nav-item">
                    <a href="cash_closure.php" class="nav-link <?php echo ($currentPage === 'cash_closure.php' || $currentPage === 'cash_closure_print.php') ? 'active' : '' ?>">
                        <i class="bi bi-cash-stack"></i> Cierre de Caja
                    </a>
                </li>
                <?php endif; ?>

            <!-- 11. Usuarios (solo admin) -->
            <?php if(is_admin()): ?>
            <li class="nav-item">
                <a href="users.php" class="nav-link <?php echo $currentPage === 'users.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-gear"></i> Usuarios
                </a>
            </li>
            <?php endif; ?>

            <!-- 12. Configuración (solo admin) -->
            <?php if(is_admin()): ?>
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $currentPage === 'settings.php' ? 'active' : '' ?>">
                    <i class="bi bi-gear"></i> Configuración
                </a>
            </li>
            <?php endif; ?>

            <!-- 13. Cerrar sesión -->
            <li class="nav-item" style="margin-top: 2rem;">
                <a href="logout.php" class="nav-link">
                    <i class="bi bi-box-arrow-right"></i> Cerrar sesión
                </a>
            </li>
        </ul>
    </nav>
</aside>
<script>
    (function(){
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const btn = document.querySelector('.sidebar-toggle');
        if(!sidebar || !overlay || !btn) return;
        function open(){ sidebar.classList.add('open'); overlay.classList.add('show'); }
        function close(){ sidebar.classList.remove('open'); overlay.classList.remove('show'); }
        btn.addEventListener('click', ()=>{
            if(sidebar.classList.contains('open')) close(); else open();
        });
        overlay.addEventListener('click', close);
        document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') close(); });
    })();

    // Cálculo dinámico en cliente: extraer color dominante del logo y aplicarlo
    (function(){
        const logoEl = document.querySelector('.sidebar-logo');
        const sidebar = document.getElementById('sidebar');
        if(!logoEl || !sidebar) return;
        try{
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.src = logoEl.src + (logoEl.src.includes('?') ? '&' : '?') + 't=' + Date.now(); // evitar cache
            img.onload = function(){
                const w = 32, h = 32;
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0,0,w,h);
                const data = ctx.getImageData(0,0,w,h).data;
                // Histograma de color dominante (bins 8x8x8) filtrando baja saturación y extremos
                const bins = new Map();
                const sums = new Map();
                for(let i=0;i<data.length;i+=4){
                    const a = data[i+3]; if(a < 32) continue;
                    const r = data[i], g = data[i+1], b = data[i+2];
                    const maxc = Math.max(r,g,b), minc = Math.min(r,g,b);
                    const delta = maxc - minc; const sat = maxc === 0 ? 0 : (delta / maxc);
                    const val = maxc/255;
                    if(sat < 0.25) continue; if(val > 0.98 || val < 0.08) continue;
                    const qr = r>>5, qg = g>>5, qb = b>>5; // 0..7
                    const key = (qr<<6)|(qg<<3)|qb;
                    bins.set(key, (bins.get(key)||0)+1);
                    const s = sums.get(key)||[0,0,0]; s[0]+=r; s[1]+=g; s[2]+=b; sums.set(key,s);
                }
                let hex = null, text = '#ffffff', rr=31,gg=41,bb=55;
                if(bins.size){
                    // encontrar bin dominante
                    let bestKey=null, bestCount=-1;
                    for(const [k,cnt] of bins.entries()){ if(cnt>bestCount){ bestKey=k; bestCount=cnt; } }
                    const s = sums.get(bestKey); const cnt = bins.get(bestKey);
                    const r = Math.round(s[0]/cnt), g = Math.round(s[1]/cnt), b = Math.round(s[2]/cnt);
                    rr=r; gg=g; bb=b;
                    hex = '#' + [r,g,b].map(x=>x.toString(16).padStart(2,'0')).join('');
                    const yiq = ((r*299)+(g*587)+(b*114))/1000;
                    text = (yiq >= 150) ? '#111111' : '#ffffff';
                }
                if(hex){
                    let styleTag = document.getElementById('sidebarThemeStyleRuntime');
                    if(!styleTag){ styleTag = document.createElement('style'); styleTag.id = 'sidebarThemeStyleRuntime'; document.body.appendChild(styleTag); }
                    styleTag.textContent = `
                        :root{ --primary:${hex} !important; --on-primary:${text} !important; --primary-soft: rgba(${rr},${gg},${bb},0.10) !important; }
                        body{ background: var(--primary-soft) !important; }
                        .btn{ background: var(--primary) !important; color: var(--on-primary) !important; }
                        .nav-link.active{ background: var(--primary) !important; color: var(--on-primary) !important; }
                        .sidebar{ background:${hex} !important; color:${text} !important; }
                        .sidebar .nav-link{ color:${text} !important; }
                        .sidebar .nav-link i{ color: inherit !important; }
                        .sidebar .nav-link.active{ background: rgba(${text==='#ffffff'?'255,255,255':'0,0,0'},0.15) !important; }
                        .sidebar .company-name{ color:${text} !important; }
                        .sidebar .sidebar-header small{ color:${text} !important; opacity: .85; }
                        .sidebar .sidebar-toggle{ color:${text} !important; }
                        .nav-link:hover{ background: rgba(${text==='#ffffff'?'255,255,255':'0,0,0'},0.08) !important; }
                        .product-row:hover,
                        .client-row:hover { background: rgba(${rr},${gg},${bb},0.10) !important; }
                        select,
                        select.form-control,
                        #modalPaymentMethod,
                        #payment_method {
                            background: rgba(${rr},${gg},${bb},0.10) !important;
                            border: 1px solid ${hex} !important;
                            color: #333 !important;
                            transition: all 0.2s ease;
                        }
                        select:focus,
                        select.form-control:focus {
                            border-color: ${hex} !important;
                            box-shadow: 0 0 0 3px rgba(${rr},${gg},${bb},0.10) !important;
                            outline: none !important;
                        }
                        select:hover {
                            border-color: ${hex} !important;
                        }
                        input[type="date"],
                        input[type="datetime-local"],
                        input[type="time"] {
                            background: rgba(${rr},${gg},${bb},0.10) !important;
                            border: 1px solid ${hex} !important;
                            color: #333 !important;
                            transition: all 0.2s ease;
                        }
                        input[type="date"]:focus,
                        input[type="datetime-local"]:focus,
                        input[type="time"]:focus {
                            border-color: ${hex} !important;
                            box-shadow: 0 0 0 3px rgba(${rr},${gg},${bb},0.10) !important;
                            outline: none !important;
                        }
                        input[type="date"]:hover,
                        input[type="datetime-local"]:hover,
                        input[type="time"]:hover {
                            border-color: ${hex} !important;
                        }
                    `;
                }
            };
        }catch(e){ /* ignorar errores */ }
    })();
</script>