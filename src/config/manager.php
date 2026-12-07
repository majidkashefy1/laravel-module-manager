<?php

use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;

return [
    'package_name' => 'module management.',
    'description' => 'for manage all modules.',
    'modules' => base_path('modules'),
    'directory' => 'ModuleManagement',
    'psr-4' => 'Kashefy\\Modules\\',

    /*
     * Whether a module found in the modules directory for the first time is
     * activated right away. Set MODULES_AUTO_ACTIVATE=false to require an
     * administrator to activate new modules through the API.
     */
    'auto_activate' => env('MODULES_AUTO_ACTIVATE', true),

    /*
     * API version used for module routes and route folders.
     */
    'api_version' => 'v1',

    /*
     * Routes of the module manager API (list, activate, install, ...).
     * Every middleware listed here must exist in the host application.
     *
     * 'ability' is a Gate ability checked after the middleware (via "can:").
     * The package defines it to deny everyone; grant it in your application:
     *     Gate::define('manage-modules', fn ($user) => $user->is_admin);
     * Set it to null to rely on the middleware alone.
     */
    'routes' => [
        'prefix' => '{locale}/api/v1',
        'middleware' => ['api', 'auth:sanctum'],
        'ability' => 'manage-modules',
    ],

    /*
     * Middleware for the routes of generated modules: 'middleware' wraps all of a
     * module's routes, 'admin_middleware' its admin-api.php and 'client_middleware'
     * its user-api.php routes.
     */
    'module_routes' => [
        'middleware' => ['pcm'],
        'admin_middleware' => ['api', 'admin'],
        'client_middleware' => ['api', 'client'],
    ],
    'migration' => ModuleManagerServiceProvider::packagePath('database' . DIRECTORY_SEPARATOR . 'migrations'),

    'stubs' => [
//        'enabled' => false,
        'path' => ModuleManagerServiceProvider::packagePath('Console' . DIRECTORY_SEPARATOR . 'Commands' . DIRECTORY_SEPARATOR . 'stubs'),
        'files' => [
            'routes/admin-api' => 'src' . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'v1' . DIRECTORY_SEPARATOR . 'admin-api.php', // 'stub file location'=>'module file location'
            'routes/user-api' => 'src' . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'v1' . DIRECTORY_SEPARATOR . 'user-api.php',

            'scaffold/config' => 'src' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php',
            'scaffold/provider' => 'src' . DIRECTORY_SEPARATOR . 'Providers' . DIRECTORY_SEPARATOR . 'BaseServiceProvider.php',

            'repositories/eloquent-interface' => 'src' . DIRECTORY_SEPARATOR . 'Repositories' . DIRECTORY_SEPARATOR . 'EloquentRepositoryInterface.php',
            'repositories/eloquent/eloquent' => 'src' . DIRECTORY_SEPARATOR . 'Repositories' . DIRECTORY_SEPARATOR . 'Eloquent' . DIRECTORY_SEPARATOR . 'BaseRepository.php',
            'repositories/admin/eloquent-interface' => 'src' . DIRECTORY_SEPARATOR . 'Repositories' . DIRECTORY_SEPARATOR . 'Admin' . DIRECTORY_SEPARATOR . 'BaseModuleRepositoryInterface.php',
            'repositories/admin/eloquent/eloquent' => 'src' . DIRECTORY_SEPARATOR . 'Repositories' . DIRECTORY_SEPARATOR . 'Admin' . DIRECTORY_SEPARATOR . 'Eloquent' . DIRECTORY_SEPARATOR . 'BaseModuleRepository.php',
            'repositories/client/eloquent-interface' => 'src' . DIRECTORY_SEPARATOR . 'Repositories' . DIRECTORY_SEPARATOR . 'Client' . DIRECTORY_SEPARATOR . 'BaseModuleRepositoryInterface.php',
            'repositories/client/eloquent/eloquent' => 'src' . DIRECTORY_SEPARATOR . 'Repositories' . DIRECTORY_SEPARATOR . 'Client' . DIRECTORY_SEPARATOR . 'Eloquent' . DIRECTORY_SEPARATOR . 'BaseModuleRepository.php',

            'exceptions/base' => 'src' . DIRECTORY_SEPARATOR . 'Exceptions' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'v1' . DIRECTORY_SEPARATOR . 'BaseException.php',

            'database/seeders/PermissionSeeder' => 'src' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders' . DIRECTORY_SEPARATOR . 'PermissionSeeder.php',

            'resources/lang/en/admin' => 'src' . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . 'admin.php',
            'resources/lang/en/client' => 'src' . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'lang' . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . 'client.php',

            'services/base' => 'src' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'BaseService.php',
            'services/response/json' => 'src' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Responses' . DIRECTORY_SEPARATOR . 'JsonResponse.php',

            'tests/client/route-test' => 'tests' . DIRECTORY_SEPARATOR . 'Feature' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'Client' . DIRECTORY_SEPARATOR . 'RouteTest.php',
            'tests/admin/route-test' => 'tests' . DIRECTORY_SEPARATOR . 'Feature' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'Admin' . DIRECTORY_SEPARATOR . 'RouteTest.php',
            'tests/parent' => 'tests' . DIRECTORY_SEPARATOR . 'Feature' . DIRECTORY_SEPARATOR . 'ParentTestCase.php',
        ],
        'replacements' => [
            'scaffold/provider' => ['MODULE_NAME', 'MODULE_DIR_NAME', 'NAMESPACE_SERVICE_PROVIDER'],
            'routes/admin-api' => ['MODULE_NAME'],
            'routes/user-api' => ['MODULE_NAME'],
            'scaffold/config' => ['MODULE_NAME', 'MODULE_DIR_NAME'],
            'repositories/eloquent-interface' => ['NAMESPACE_REPOSITORIES'],
            'repositories/eloquent/eloquent' => ['NAMESPACE_REPOSITORIES'],
            'repositories/admin/eloquent-interface' => ['NAMESPACE_REPOSITORIES'],
            'repositories/admin/eloquent/eloquent' => ['NAMESPACE_REPOSITORIES'],
            'repositories/client/eloquent-interface' => ['NAMESPACE_REPOSITORIES'],
            'repositories/client/eloquent/eloquent' => ['NAMESPACE_REPOSITORIES'],
            'exceptions/base' => ['NAMESPACE_EXCEPTIONS', 'NAMESPACE_SERVICES'],
            'database/seeders/PermissionSeeder' => ['NAMESPACE_SEEDERS', 'MODULE_NAME'],
            'services/base' => ['NAMESPACE_SERVICES'],
            'services/response/json' => ['NAMESPACE_SERVICES'],

            'tests/client/route-test' => ['NAMESPACE_TESTS', 'MODULE_NAME'],
            'tests/admin/route-test' => ['NAMESPACE_TESTS', 'MODULE_NAME'],
            'tests/parent' => ['NAMESPACE_TESTS'],
        ],
        'structures' => [
            'src' => [
                'config' => [],
                'resources' => [
                    'lang' => [
                        'en' => [],
                    ],
                    'views' => [],
                ],
                'database' => [
                    'factories' => [],
                    'migrations' => [],
                    'seeders' => [],
                ],
                'Exceptions' => [
                    'api' => [
                        'v1' => [],
                    ]
                ],
                'Http' => [
                    'Controllers' => [
                        'api' => [
                            'v1' => [
                                'Admin' => [],
                                'Client' => [],
                            ]
                        ]
                    ],
                    'Facades' => [],
                    'Requests' => [
                        'api' => [
                            'v1' => [
                                'Admin' => [],
                                'Client' => [],
                            ]
                        ]
                    ],
                    'Resources' => [
                        'api' => [
                            'v1' => [
                                'Admin' => [],
                                'Client' => [],
                            ]
                        ]
                    ],
                    'Middleware' => [

                    ]
                ],
                'jobs' => [],
                'listeners' => [],
                'mail' => [],
                'Events' => [],
                'Models' => [],
                'Providers' => [],
                'Repositories' => [
                    'Admin' => [
                        'Eloquent' => [],
                    ],
                    'Client' => [
                        'Eloquent' => [],
                    ],
                    'Eloquent' => [],
                ],
                'routes' => [
                    'api' => [
                        'v1' => [],
                    ]
                ],
                'Services' => [
                    'Responses' => [],
                ],
            ],
            'tests' => [
                'Feature' => [
                    'Controllers' => [
                        'Admin' => [],
                        'Client' => [
                            'Validations' => [],
                        ],
                    ],
                    'Models' => [],
                ],
                'Unit' => [],
            ]
        ],
        'dependencies_module' => [
            "spatie/laravel-permission", // To apply permissions for modules by the super admin.
        ],
        'gitkeep' => true,
    ],
];
