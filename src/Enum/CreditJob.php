<?php

declare(strict_types=1);

namespace App\Enum;

enum CreditJob: int
{
    case Director = 1;
    case Writer = 2;
    case Screenplay = 3;
    case Producer = 4;
    case ExecutiveProducer = 5;
    case Composer = 6;
    case Cinematographer = 7;
    case Editor = 8;
    case CastingDirector = 9;

    public static function fromTmdbJob(string $job): ?self
    {
        $name = str_replace(' ', '', $job);

        return match ($name) {
            'Director' => self::Director,
            'Writer', 'Novel' => self::Writer,
            'Screenplay' => self::Screenplay,
            'Producer' => self::Producer,
            'ExecutiveProducer' => self::ExecutiveProducer,
            'OriginalMusicComposer', 'MusicComposer', 'Composer' => self::Composer,
            'DirectorOfPhotography', 'Photography' => self::Cinematographer,
            'Editor' => self::Editor,
            'Casting', 'CastingDirector' => self::CastingDirector,
            default => null,
        };
    }
}
