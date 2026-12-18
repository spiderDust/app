<?php

declare(strict_types=1);

namespace App\Enum;

enum WatchedStatus: int
{
    case Wishlist = 1;
    case Watching = 2;
    case Watched = 3;
    case ToContinue = 4;
    case Paused = 5;
    case Dropped = 6;
}
