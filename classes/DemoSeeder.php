<?php namespace PixelVault\Publishing\Classes;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PixelVault\Publishing\Models\Image;
use PixelVault\Publishing\Models\ImageFile;
use PixelVault\Publishing\Models\Member;
use Throwable;

class DemoSeeder extends Seeder
{
    private const MEMBERS = [
        'harbor' => ['Harbor Studio', ['First Light at Low Tide', 'Amber Breakwater', 'Quiet Headland', 'Harbor Sketch']],
        'ridge' => ['Ridge Editions', ['Blue Ridge Layers', 'Sun Above the Pass', 'Distant Snowline', 'Pass Sketch']],
        'dune' => ['Dune Collective', ['Copper Dunes', 'Windward Slope', 'A Pale Horizon', 'Dune Sketch']],
        'cloud' => ['Cloud Workshop', ['Cloud Bank', 'After the Squall', 'Evening Inversion', 'Cloud Sketch']],
        'lake' => ['Lake Archive', ['Still Water', 'Island at Dusk', 'North Shore Light', 'Lake Sketch']],
    ];

    private const PALETTES = [
        [[245, 180, 131], [39, 54, 70], [65, 105, 110]],
        [[174, 203, 226], [42, 54, 93], [94, 129, 163]],
        [[255, 193, 120], [86, 43, 39], [164, 88, 53]],
        [[203, 182, 216], [56, 55, 82], [112, 93, 128]],
        [[238, 211, 161], [47, 78, 66], [99, 133, 106]],
    ];

    public function run(): void
    {
        $palettes = array_combine(array_keys(self::MEMBERS), self::PALETTES);
        foreach (self::MEMBERS as $slug => [$name, $titles]) {
            $email = "pixelvault-demo-$slug@example.test";
            if (Member::where('email', $email)->exists()) {
                continue;
            }

            $palette = $palettes[$slug];
            $attachments = [];
            try {
                DB::transaction(function () use ($email, $name, $titles, $palette, &$attachments) {
                    $member = Member::create([
                        'name' => $name,
                        'email' => $email,
                        'bio' => 'A fictional studio contributing original landscape studies to the demo gallery.',
                        'password' => Hash::make(bin2hex(random_bytes(24))),
                    ]);

                    foreach ($titles as $index => $title) {
                        $draft = $index === 3;
                        $attachment = new ImageFile;
                        $attachment->is_public = false;
                        $attachments[] = $attachment;
                        $attachment->fromData($this->landscape($palette, $index), 'landscape-study.png');

                        $image = new Image([
                            'title' => $title,
                            'description' => $draft
                                ? 'An unpublished composition in the studio collection.'
                                : 'An original digital landscape study of atmospheric light and layered terrain.',
                            'filter' => 'original',
                            'status' => $draft ? 'draft' : 'published',
                        ]);
                        $image->member_id = $member->id;
                        $image->image_file = $attachment;
                        $image->save();
                    }
                });
            } catch (Throwable $error) {
                foreach ($attachments as $attachment) {
                    if ($attachment->disk_name) {
                        $attachment->getDisk()->delete($attachment->getDiskPath());
                    }
                }

                throw $error;
            }
        }
    }

    private function landscape(array $palette, int $variation): string
    {
        $width = 800;
        $height = 520;
        $canvas = imagecreatetruecolor($width, $height);
        [$sky, $foreground, $ridge] = $palette;
        for ($y = 0; $y < $height; $y++) {
            $mix = $y / $height;
            $rgb = array_map(fn ($channel) => (int) ($channel + (255 - $channel) * $mix * .35), $sky);
            imageline($canvas, 0, $y, $width, $y, imagecolorallocate($canvas, ...$rgb));
        }

        imagefilledellipse($canvas, 180 + $variation * 135, 122 + $variation * 14, 84, 84,
            imagecolorallocate($canvas, 255, 233, 180));
        foreach ([$ridge, $foreground] as $layer => $color) {
            $ink = imagecolorallocate($canvas, ...$color);
            for ($x = 0; $x < $width; $x++) {
                $wave = sin($x / 95 + $variation + $layer) * 43 + sin($x / 33 + $layer) * 11;
                imageline($canvas, $x, (int) (290 + $layer * 112 + $wave), $x, $height, $ink);
            }
        }

        ob_start();
        try {
            imagepng($canvas);
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
