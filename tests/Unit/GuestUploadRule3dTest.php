<?php

use Dashed\DashedCore\Security\Uploads\GuestUploadRule;
use Illuminate\Http\UploadedFile;

function drieDBestand(string $naam, string $inhoud): UploadedFile
{
    $pad = tempnam(sys_get_temp_dir(), 'g3d');
    file_put_contents($pad, $inhoud);

    return new UploadedFile($pad, $naam, null, null, true);
}

it('laat binaire STL, ASCII STL en OBJ door', function (string $naam, string $inhoud) {
    expect(GuestUploadRule::rejectionReason(drieDBestand($naam, $inhoud)))->toBeNull();
})->with([
    'binaire stl' => ['model.stl', str_repeat("\0\x01\x02\x03", 100)],
    'ascii stl' => ['model.stl', "solid x\nendsolid x\n"],
    'obj' => ['model.obj', "v 0 0 0\nv 1 0 0\nv 0 1 0\nf 1 2 3\n"],
]);

it('blokkeert nog steeds svg en php', function (string $naam, string $inhoud) {
    expect(GuestUploadRule::rejectionReason(drieDBestand($naam, $inhoud)))->not->toBeNull();
})->with([
    'svg' => ['a.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
    'php' => ['a.php', '<?php echo 1;'],
    'bin' => ['a.bin', "\0\0\0\0"],
]);
