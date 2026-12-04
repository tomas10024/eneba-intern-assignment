<?php

namespace App\Http;

use Illuminate\Http\Request;

class VisitorAddress
{
    /** For counting attempts. One IPv6 customer has a whole /64 network, so its addresses count together. */
    public static function of(Request $request): string
    {
        $bytes = (string) @inet_pton((string) $request->ip());

        return bin2hex(strlen($bytes) === 16 ? substr($bytes, 0, 8) : $bytes);
    }
}
