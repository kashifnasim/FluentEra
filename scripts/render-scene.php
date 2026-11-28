<?php
// Original scene for describing observations and marking inferences. Requires GD.
$scene = imagecreatetruecolor(800, 440);
function color(int $rgb): int {return $rgb;}
imagefilledrectangle($scene, 0, 0, 800, 440, color(0xdbece7));
imagefilledellipse($scene, 653, 77, 74, 74, color(0xf6d483));
imagefilledellipse($scene, 65, 350, 620, 245, color(0xa1c9b5));
imagefilledellipse($scene, 680, 328, 700, 200, color(0x96baa5));
imagefilledrectangle($scene, 0, 340, 800, 440, color(0xd8cbb8));
foreach ([450,690] as $x) {imagefilledrectangle($scene,$x,272,$x+12,365,color(0x354e47));}
foreach ([223,248,273] as $y) {imagefilledrectangle($scene,430,$y,720,$y+17,color(0x886144));}
imagefilledrectangle($scene,547,236,596,272,color(0xefbc4e));
imagesetthickness($scene,5);
imagearc($scene,571,236,22,31,180,360,color(0x6a512a));
imagesetthickness($scene,8);
foreach ([145,310] as $x) {imageellipse($scene,$x,323,89,89,color(0x314442));}
foreach ([[145,323,197,251],[197,251,224,323],[224,323,145,323],[224,323,281,249],[197,251,281,249],[281,249,310,323]] as [$x1,$y1,$x2,$y2]) {
    imageline($scene,$x1,$y1,$x2,$y2,color(0x42786a));
}
imageline($scene,197,251,188,233,color(0x354e47));
imageline($scene,174,233,201,233,color(0x354e47));
imageline($scene,281,249,280,222,color(0x354e47));
imageline($scene,280,222,300,222,color(0x354e47));
imagepng($scene,__DIR__.'/../apps/api/public/stimuli/park-bench.png');
