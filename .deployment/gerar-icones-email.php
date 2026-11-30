<?php
define('CLI_SCRIPT', true);
$directory = '/tmp/email-icons';
if (!is_dir($directory)) { mkdir($directory, 0755, true); }
foreach (['book', 'checklist', 'resume', 'medal', 'clock', 'cap'] as $name) {
    foreach (['white' => [255,255,255], 'blue' => [32,49,92]] as $tone => $rgb) {
        $image = imagecreatetruecolor(192, 192);
        imagealphablending($image, false);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefill($image, 0, 0, $transparent);
        imagesavealpha($image, true);
        imagealphablending($image, true);
        $color = imagecolorallocate($image, ...$rgb);
        imagesetthickness($image, 8);
        $line = static fn($x1,$y1,$x2,$y2) => imageline($image, $x1*3, $y1*3, $x2*3, $y2*3, $color);
        $circle = static fn($x,$y,$w,$h) => imageellipse($image, $x*3, $y*3, $w*3, $h*3, $color);
        $polygon = static function(array $points) use ($image,$color): void {
            imagefilledpolygon($image, array_map(static fn($v) => $v*3, $points), $color);
        };
        switch ($name) {
            case 'book':
                $line(10,13,29,17); $line(29,17,32,21); $line(32,21,35,17); $line(35,17,54,13);
                $line(10,13,10,49); $line(54,13,54,49); $line(10,49,29,53); $line(29,53,32,55);
                $line(32,55,35,53); $line(35,53,54,49); $line(32,21,32,55);
                break;
            case 'checklist':
                $line(15,10,51,10); $line(51,10,51,55); $line(51,55,15,55); $line(15,55,15,10);
                foreach ([23,35,47] as $y) { $line(21,$y-1,24,$y+2); $line(24,$y+2,29,$y-4); $line(35,$y,44,$y); }
                break;
            case 'resume':
                $circle(32,32,46,46); $line(19,32,44,32); $line(34,22,44,32); $line(44,32,34,42);
                break;
            case 'medal':
                $circle(32,25,30,30); $circle(32,25,17,17);
                $polygon([21,38,29,42,24,57,18,51,11,52]);
                $polygon([35,42,43,38,53,52,46,51,40,57]);
                break;
            case 'clock':
                $circle(32,32,46,46); $line(32,16,32,32); $line(32,32,44,38);
                break;
            case 'cap':
                $polygon([5,24,32,11,59,24,32,37]);
                $line(16,34,16,44); $line(16,44,32,51); $line(32,51,48,44); $line(48,44,48,34);
                $line(58,25,58,46); $circle(58,49,4,4);
                break;
        }
        $small = imagecreatetruecolor(96,96);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $image, 0,0,0,0,96,96,192,192);
        imagepng($small, "$directory/$name-$tone.png");
        imagedestroy($small); imagedestroy($image);
    }
}
echo "Doze ícones PNG locais preparados.\n";
