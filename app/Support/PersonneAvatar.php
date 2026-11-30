<?php

namespace App\Support;

use Faker\Factory;

final class PersonneAvatar
{
    public static function forId(string $id): array
    {
        $hash = hash('sha256', 'personne-avatar:'.$id);
        $seeds = str_split(substr($hash, 0, 10), 2);

        // Faker generates the portrait traits in a normal development install.
        // Keep rendering available when Composer omits development dependencies.
        $traits = array_map(hexdec(...), $seeds);
        if (class_exists(Factory::class)) {
            $faker = Factory::create();
            $faker->seed((int) hexdec(substr($hash, 0, 7)));

            try {
                $traits = array_map(fn (): int => $faker->numberBetween(0, 255), $seeds);
            } finally {
                $faker->seed();
            }
        }

        [$background, $shirt, $skin, $hair, $style] = $traits;
        $backgrounds = ['#eeecfd', '#d8edfb', '#ddf3e9', '#fae8d8', '#f8e2eb', '#e9edfa'];
        $shirts = ['#5043b6', '#30699d', '#3a7766', '#a54b67', '#916335', '#454c7a'];
        $skinTones = ['#f6cfad', '#e9b18b', '#d89973', '#be805f', '#a06750', '#895740'];
        $hairColors = ['#302135', '#49312b', '#6a412f', '#9b6040', '#1e293b'];
        $hairShapes = [
            'M18 26C12 5 45 1 47 22l-5-6c-8 4-13 4-21 3Z',
            'M18 26C14 5 32 1 41 8q9 5 5 19l-5-10q-8 4-15-1Z',
            'M18 27C11 12 22 4 33 5c13 0 18 11 13 23l-4-9q-9-8-19 0Z',
            'M18 25C14 8 23 5 32 5c10 0 18 8 14 19l-3-6-5 1-5-3-6 3-5-1Z',
        ];

        return [
            'background' => $backgrounds[$background % count($backgrounds)],
            'shirt' => $shirts[$shirt % count($shirts)],
            'skin' => $skinTones[$skin % count($skinTones)],
            'hair' => $hairColors[$hair % count($hairColors)],
            'hairPath' => $hairShapes[$style % count($hairShapes)],
            'glasses' => $style % 3 === 0,
            // The identifier also distinguishes portraits whose generated traits coincide.
            'code' => $id,
        ];
    }
}
