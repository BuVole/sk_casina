<?php
/** Test WebP modulu (P1-09). Dev: wp eval-file docs/tests/test-webp.php – pracuje v uploads/sk-webp-test/ a na konci ho zmaže. */
defined('ABSPATH') || exit;
$F = 0;
$ok = static function ($c, $m) use (&$F) { echo ($c ? 'OK   ' : 'CHYBA') . "  $m\n"; if (!$c) $F++; };
$up = wp_get_upload_dir();
$dir = $up['basedir'] . '/sk-webp-test'; $url = $up['baseurl'] . '/sk-webp-test';
wp_mkdir_p($dir);
echo 'Imagick: ' . (class_exists('Imagick') ? 'áno' : 'nie') . "\n";

// 1) PNG s priehľadnosťou 1200×600
$im = imagecreatetruecolor(1200, 600); imagesavealpha($im, true); imagealphablending($im, false);
imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
imagefilledellipse($im, 600, 300, 500, 300, imagecolorallocatealpha($im, 23, 78, 215, 0));
mt_srand(7); for ($y = 150; $y < 450; $y++) for ($x = 300; $x < 900; $x++) imagesetpixel($im, $x, $y, imagecolorallocatealpha($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), 0)); // fotografický obsah
imagepng($im, "$dir/alfa.png"); imagedestroy($im);
$ok(sk_webp_make("$dir/alfa.png"), 'PNG 1200 px: vznikla WebP kópia');
$s = @getimagesize("$dir/alfa.png.sk.webp");
$ok($s && $s[0] === 900, 'kópia má šírku 900 px (' . ($s[0] ?? '?') . ')');
$w = @imagecreatefromwebp("$dir/alfa.png.sk.webp");
$a = $w ? (imagecolorat($w, 5, 5) >> 24) & 0x7F : 0;
$ok($w && $a > 100, 'priehľadnosť zachovaná (alfa v rohu = ' . $a . '/127)');
$ok(filesize("$dir/alfa.png") > 0 && is_file("$dir/alfa.png"), 'originál ostal na disku');

// 2) náhradný editor bez Imagick
define('SK_WEBP_NO_IMAGICK', true);
copy("$dir/alfa.png", "$dir/gd.png");
$ok(sk_webp_make("$dir/gd.png") && (@getimagesize("$dir/gd.png.sk.webp")[0] ?? 0) === 900, 'bez Imagick (editor WordPressu): kópia 900 px');

// 3) malý, už optimalizovaný originál – menší súbor má prednosť
$im = imagecreatetruecolor(40, 40); imagefill($im, 0, 0, imagecolorallocate($im, 200, 200, 200));
imagejpeg($im, "$dir/maly.jpg", 5); imagedestroy($im);
$r = sk_webp_make("$dir/maly.jpg");
$ok(!$r ? !is_file("$dir/maly.jpg.sk.webp") : filesize("$dir/maly.jpg.sk.webp") < filesize("$dir/maly.jpg"),
	'malý originál (' . filesize("$dir/maly.jpg") . ' B): ' . ($r ? 'kópia je menšia (' . filesize("$dir/maly.jpg.sk.webp") . ' B)' : 'kópia sa nepoužije, originál je menší'));

// 4) animácia
$anim = false;
if (class_exists('Imagick')) {
	try {
		$x = new Imagick();
		foreach (['red', 'blue'] as $c) { $f = new Imagick(); $f->newImage(1000, 200, new ImagickPixel($c)); $f->setImageFormat('webp'); $f->setImageDelay(50); $x->addImage($f); }
		$x->setFormat('webp'); $anim = $x->writeImages("$dir/anim.webp", true) && (new Imagick("$dir/anim.webp"))->getNumberImages() > 1;
	} catch (Throwable $e) { $anim = false; }
}
if ($anim) $ok(!sk_webp_make("$dir/anim.webp") && !is_file("$dir/anim.webp.sk.webp"), 'animované WebP 1000 px: bez kópie, animácia ostáva');
else echo "NEOTESTOVANÉ  animácia (Imagick tu nevie zapísať animované WebP)\n";

// 5) prepis HTML
$html = '<html><head><meta property="og:image" content="' . $url . '/alfa.png"><script type="application/ld+json">{"image":"' . $url . '/alfa.png"}</script></head>'
	. '<body><img src="' . $url . '/alfa.png"><img src="' . $url . '/bez-kopie.png"></body></html>';
file_put_contents("$dir/bez-kopie.png", file_get_contents("$dir/alfa.png"));
$o = sk_webp_rewrite($html);
$ok(strpos($o, '<img src="' . $url . '/alfa.png.sk.webp"') !== false, 'obrázok v stránke dostane WebP kópiu');
$ok(strpos($o, 'og:image" content="' . $url . '/alfa.png"') !== false, 'Open Graph ostáva originál (väčší pre sociálne siete)');
$ok(strpos($o, '{"image":"' . $url . '/alfa.png"}') !== false, 'JSON-LD ostáva originál');
$ok(strpos($o, '<img src="' . $url . '/bez-kopie.png"') !== false, 'chýbajúca kópia: použije sa originál');
$o2 = sk_webp_rewrite('<img src="a.jpg" srcset="' . $url . '/alfa.png 1200w, ' . $url . '/gd.png 600w">');
$ok(strpos($o2, '1200w') === false && strpos($o2, '600w') !== false, 'srcset bez variant nad 900 px');

foreach (glob("$dir/*") as $f) @unlink($f);
@rmdir($dir);
echo $F ? "VÝSLEDOK: $F chýb\n" : "VÝSLEDOK: všetko OK\n";
