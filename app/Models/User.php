<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Filament\Models\Contracts\FilamentUser;

class User extends Authenticatable implements FilamentUser
{
    // ... otros traits / atributos / relaciones ...

    // ✅ Sin importar "use Filament\Panel"
    public function canAccessFilament(): bool
    {
        return true;
        
    }
    
}

