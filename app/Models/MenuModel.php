<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class MenuModel
{
    public function getMenu($group)
    {
        return DB::select('EXEC DashboardFAB_MENU ?', [$group]);
    }
} 