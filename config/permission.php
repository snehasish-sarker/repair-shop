<?php

use App\Models\Business;
use Spatie\Permission\DefaultTeamResolver;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return [

    'models' => [

        /*
         * When using the "HasPermissions" trait from this package, we need to know which
         * Eloquent model should be used to retrieve your permissions. Of course, it
         * is often just the "Permission" model but you may use whatever you like.
         *
         * The model you want to use as a Permission model needs to implement the
         * `Spatie\Permission\Contracts\Permission` contract.
         */

        'permission' => Permission::class,

        /*
         * When using the "HasRoles" trait from this package, we need to know which
         * Eloquent model should be used to retrieve your roles. Of course, it
         * is often just the "Role" model but you may use whatever you like.
         *
         * The model you want to use as a Role model needs to implement the
         * `Spatie\Permission\Contracts\Role` contract.
         */

        'role' => Role::class,

        /*
         * When using the "Teams" feature from this package, we need to know which
         * Eloquent model should be used to retrieve your teams.
         */

        'team' => Business::class,

        /*
         * When using the "HasModels" trait and passing raw IDs to syncModels,
         * attachModels, or detachModels, this model class will be used to
         * resolve those IDs. If null, defaults to the guard's model.
         */

        'default_model' => null,
    ],

    'table_names' => [

        /*
         * When using the "HasRoles" trait from this package, we need to know which
         * table should be used to retrieve your roles.
         */

        'roles' => 'roles',

        /*
         * When using the "HasPermissions" trait from this package, we need to know which
         * table should be used to retrieve your permissions.
         */

        'permissions' => 'permissions',

        /*
         * When using the "HasPermissions" trait from this package, we need to know which
         * table should be used to retrieve your models permissions.
         */

        'model_has_permissions' => 'model_has_permissions',

        /*
         * When using the "HasRoles" trait from this package, we need to know which
         * table should be used to retrieve your models roles.
         */

        'model_has_roles' => 'model_has_roles',

        /*
         * When using the "HasRoles" trait from this package, we need to know which
         * table should be used to retrieve your roles permissions.
         */

        'role_has_permissions' => 'role_has_permissions',
    ],

    'column_names' => [

        /*
         * Change this if you want to name the related pivots other than defaults.
         */

        'role_pivot_key' => null,

        'permission_pivot_key' => null,

        /*
         * Change this if you want to name the related model primary key other than
         * `model_id`.
         */

        'model_morph_key' => 'model_id',

        /*
         * Business is the tenant/team for roles and permissions.
         */

        'team_foreign_key' => 'business_id',
    ],

    /*
     * When set to true, the method for checking permissions will be registered
     * on the Laravel Gate.
     */

    'register_permission_check_method' => true,

    /*
     * Register an Octane reset listener when needed.
     */

    'register_octane_reset_listener' => false,

    /*
     * Enable role and permission assignment events.
     */

    'events_enabled' => false,

    /*
     * Enable tenant-scoped roles and permissions.
     */

    'teams' => true,

    /*
     * The class used to resolve the current business/team ID.
     */

    'team_resolver' => DefaultTeamResolver::class,

    /*
     * Passport client credentials support.
     */

    'use_passport_client_credentials' => false,

    /*
     * Include permission names in authorization exceptions.
     */

    'display_permission_in_exception' => false,

    /*
     * Include role names in authorization exceptions.
     */

    'display_role_in_exception' => false,

    /*
     * Enable wildcard permissions.
     */

    'enable_wildcard_permission' => false,

    /*
     * Custom wildcard permission interpreter.
     */

    // 'wildcard_permission' => Spatie\Permission\WildcardPermission::class,

    'cache' => [

        /*
         * Permissions are cached for 24 hours.
         */

        'expiration_time' => DateInterval::createFromDateString(
            '24 hours'
        ),

        /*
         * Permission cache key.
         */

        'key' => 'spatie.permission.cache',

        /*
         * Cache store.
         */

        'store' => 'default',
    ],
];