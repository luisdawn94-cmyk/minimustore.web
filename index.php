<?php
require __DIR__ . '/config.php';
$bcv = bcvRates();
$rate = (float) $bcv['USD'];
$whatsapp = preg_replace('/\\D+/', '', setting('whatsapp', ''));
$products = db()->query("SELECT * FROM productos WHERE activo = 1 ORDER BY creado_en DESC")->fetchAll();
$categories = db()->query("SELECT DISTINCT categoria FROM productos WHERE activo = 1 AND categoria <> '' ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);
$selected = trim($_GET['categoria'] ?? '');
$search = trim($_GET['buscar'] ?? '');
if ($selected !== '' || $search !== '') {
    $sql = "SELECT * FROM productos WHERE activo = 1"; $params = [];
    if ($selected !== '') { $sql .= " AND categoria = ?"; $params[] = $selected; }
    if ($search !== '') { $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
    $sql .= " ORDER BY creado_en DESC";
    $stmt = db()->prepare($sql); $stmt->execute($params); $products = $stmt->fetchAll();
}
$storeName = setting('nombre_tienda', 'MINIMU STORE');
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171614">
<meta name="description" content="MINIMU STORE: carteras y accesorios para completar tu estilo.">
<title><?=e($storeName)?> | Carteras & accesorios</title>
<link rel="stylesheet" href="assets/style.css">
</head><body class="storefront">
<div class="announcement">MINIMU STORE <span>·</span> EL TOQUE FINAL QUE TU OUTFIT NECESITA</div>
<header class="topbar">
<a class="brand" href="index.php"><img src="assets/minimu-logo.png" alt="MINIMU STORE" class="brand-logo"><span><?=e($storeName)?><small>CARTERAS · ACCESORIOS · ESTILO</small></span></a>
<nav><a href="#catalogo">Catálogo</a><a href="#nosotros">Nuestra esencia</a><a href="https://www.instagram.com/minimu_storee/" target="_blank" rel="noopener">Instagram ↗</a><a href="https://www.tiktok.com/@minimu_storee" target="_blank" rel="noopener">TikTok ↗</a></nav>
</header>
<section class="hero luxury-hero">
<div class="hero-copy"><span class="eyebrow">MINIMU STORE · NUEVA TEMPORADA</span>
<h1>El detalle que<br><em>define tu estilo.</em></h1>
<p>Carteras y accesorios seleccionados para acompañarte en cada ocasión. Encuentra esa pieza que habla de ti.</p>
<a class="btn btn-dark" href="#catalogo">DESCUBRIR COLECCIÓN <span>↗</span></a>
<div class="hero-note"><span class="gold-line"></span> ELEGANCIA EN CADA DETALLE</div></div>
<div class="hero-art luxury-art"><div class="art-orbit"></div><div class="bag-illustration"><div class="bag-handle"></div><div class="bag-body"><span class="bag-monogram">M</span><span class="bag-word">MINIMU</span></div></div><div class="hero-stamp">NUEVA<br>COLECCIÓN<br><b>✦</b></div></div>
</section>
<main id="catalogo" class="catalog">
<div class="section-head"><div><span class="eyebrow">SELECCIÓN MINIMU</span><h2>Piezas para destacar</h2><p class="muted">Descubre nuestros modelos disponibles.</p><p class="muted currency-note">Tasa utilizada: Euro BCV · €1 = Bs. <?=money((float)$bcv['EUR'])?> · Vigencia: <?=e($bcv['effective_date'] ?: 'Sin fecha')?><?=!$bcv['fresh'] ? ' · Se muestra la última tasa guardada' : ''?> · Referencia: Euro BCV mostrado en Al Cambio; dato consultado mediante un servicio independiente.</p></div><span class="product-count"><?=count($products)?> PRODUCTOS</span></div>
<form class="filters" method="get"><input name="buscar" placeholder="Buscar una cartera o accesorio..." value="<?=e($search)?>">
<select name="categoria"><option value="">Todas las categorías</option><?php foreach($categories as $cat): ?><option value="<?=e($cat)?>" <?=$selected===$cat?'selected':''?>><?=e($cat)?></option><?php endforeach; ?></select><button class="btn btn-outline">FILTRAR</button></form>
<div class="products"><?php foreach($products as $p):
$usd=(float)$p['precio_usd']; $ves=usdToVes($usd, $bcv);
$msg="Hola, MINIMU STORE. Me interesa: ".$p['nombre'].". Precio: $".money($usd)." / Bs. ".money($ves);
$link=$whatsapp ? "https://wa.me/".$whatsapp."?text=".rawurlencode($msg) : "#";
?>
<article class="product-card"><a class="product-open" href="producto.php?id=<?=(int)$p['id']?>" aria-label="Ver detalles de <?=e($p['nombre'])?>"><div class="product-image"><?php if($p['imagen']): ?><img src="uploads/<?=e($p['imagen'])?>" alt="<?=e($p['nombre'])?>"><?php else: ?><div class="image-placeholder"><span>MINIMU</span><small>STORE</small></div><?php endif; ?>
<?php if($p['destacado']): ?><span class="tag">SELECCIÓN MINIMU ✦</span><?php endif; ?><span class="view-product">VER PRODUCTO ↗</span></div></a>
<div class="product-info"><span class="category"><?=e($p['categoria'])?></span><div class="product-top"><h3><a href="producto.php?id=<?=(int)$p['id']?>"><?=e($p['nombre'])?></a></h3></div>
<p><?=nl2br(e($p['descripcion']))?></p><a class="details-link" href="producto.php?id=<?=(int)$p['id']?>">Ver fotografías y detalles ↗</a>
<div class="price"><strong>$<?=money($usd)?></strong><span>Bs. <?=money($ves)?></span></div>
<a class="btn btn-whatsapp" href="<?=e($link)?>" target="_blank" rel="noopener">CONSULTAR POR WHATSAPP ↗</a></div></article>
<?php endforeach; ?></div>
<?php if(!$products): ?><div class="empty"><h3>Muy pronto, nuevas piezas para ti</h3><p>Estamos preparando nuestra colección.</p></div><?php endif; ?>
</main>
<section id="nosotros" class="about luxury-about"><img src="assets/minimu-logo.png" alt="" class="about-logo"><span class="eyebrow">UNA MARCA, MUCHOS DETALLES</span><h2>Tu estilo merece ese toque especial.</h2><p>En MINIMU STORE creemos que los accesorios hacen la diferencia. Descubre carteras y piezas elegidas para acompañar tu esencia.</p><div class="social-links"><a href="https://www.instagram.com/minimu_storee/" target="_blank" rel="noopener" class="instagram-link">SÍGUENOS EN INSTAGRAM @MINIMU_STOREE ↗</a><a href="https://www.tiktok.com/@minimu_storee" target="_blank" rel="noopener" class="instagram-link">SÍGUENOS EN TIKTOK @MINIMU_STOREE ↗</a></div></section>
<footer class="luxury-footer"><a class="footer-brand" href="index.php">MINIMU <span>STORE</span></a><span>© <?=date('Y')?> MINIMU STORE · TODOS LOS DERECHOS RESERVADOS</span><div class="footer-social"><a href="https://www.instagram.com/minimu_storee/" target="_blank" rel="noopener">Instagram</a><a href="https://www.tiktok.com/@minimu_storee" target="_blank" rel="noopener">TikTok</a></div><a href="admin/login.php">Administración</a></footer>
</body></html>
