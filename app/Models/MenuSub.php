<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuSub extends Model
{
    protected $fillable = ['menu_id', 'title', 'order', 'url', 'icon', 'itemsub', 'is_active'];

    // Menyebutkan nama tabel jika berbeda dari default
    protected $table = 'menu_subs';

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
