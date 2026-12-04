<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string $encrypted_code
 * @property string $status
 */
#[Hidden(['encrypted_code', 'code_hash'])]
class GameKey extends Model {}
