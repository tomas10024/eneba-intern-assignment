<?php

return [

    // Encrypts game keys and finds duplicates. Separate from APP_KEY, so a leak of one does not open the other.
    // Losing it makes every stored key unreadable. Format: "base64:" and 32 random bytes.
    'secret' => env('GAME_KEY_SECRET'),

];
