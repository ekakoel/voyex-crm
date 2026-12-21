<?php

namespace App\Support;

use Illuminate\Support\Str;

class RoleOtherPermissionGroups
{
    /**
     * Group dotted, non-module permission names by their first namespace segment.
     *
     * @param  iterable<string>  $permissionNames
     * @return array<string, array<int, string>>
     */
    public static function group(iterable $permissionNames): array
    {
        $groups = [];

        foreach ($permissionNames as $permissionName) {
            $prefix = Str::before((string) $permissionName, '.');
            $groupName = $prefix !== ''
                ? Str::headline($prefix)
                : 'General';
            $groups[$groupName][] = (string) $permissionName;
        }

        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($groups as &$permissions) {
            sort($permissions, SORT_NATURAL | SORT_FLAG_CASE);
        }
        unset($permissions);

        return $groups;
    }
}
