<?php

namespace App\Http\Middleware;

use App\Models\Lov;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * CR-008: checks the permission of the lookup list being used.
 *
 * Four individual lists and the skills lists have permissions of their own. The other
 * business and embassy lists have none, so they follow the sidebar: any lookup permission.
 */
class LovPermission
{
    private const MODULES = [
        'level' => 'levels',
        'influence-ability' => 'influence_ability',
        'industry-area' => 'industry_area',
        'work-domain' => 'work_domain',
        'skills' => 'skills',
        'service-skills' => 'skills',
    ];

    public function handle(Request $request, Closure $next, string $action)
    {
        $lov = $request->route('lov');
        $type = $lov instanceof Lov ? $lov->lovType?->slug : $request->route('type');

        abort_unless(self::allows($request->user(), $action, $type), 403);

        return $next($request);
    }

    /** @param string $action view, create, edit or delete */
    public static function allows(User $user, string $action, ?string $type): bool
    {
        $type = strtolower(trim((string) $type));
        $modules = isset(self::MODULES[$type]) ? [self::MODULES[$type]] : array_unique(self::MODULES);

        foreach ($modules as $module) {
            if ($user->can(["manage_$module", "{$action}_$module"])) {
                return true;
            }
        }

        return false;
    }
}
