<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('negocio.{negocioId}.pedidos', function ($user, int $negocioId) {
    if (! $user) {
        return false;
    }

    return DB::table('sistem_negocios_usuarios')
        ->where('id_usuario', $user->id)
        ->where('id_negocio', $negocioId)
        ->where('estatus', 'A')
        ->exists();
});
