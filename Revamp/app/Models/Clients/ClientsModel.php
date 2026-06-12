<?php

namespace App\Models\Clients;

use App\Models\Concerns\UsesReadWriteConnection;
use Illuminate\Database\Eloquent\Model;

abstract class ClientsModel extends Model
{
    use UsesReadWriteConnection;

    protected static string $readConnection = 'clients_ro';

    protected static string $writeConnection = 'clients';

    public $timestamps = false;
}
