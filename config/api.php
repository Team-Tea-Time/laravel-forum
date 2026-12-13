<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enable/disable feature
    |--------------------------------------------------------------------------
    |
    | Whether or not to enable the API feature.
    |
    */

    'enable' => true,

    /*
    |--------------------------------------------------------------------------
    | Enable/disable search
    |--------------------------------------------------------------------------
    |
    | Whether or not to enable the post search endpoint.
    |
    */

    'enable_search' => true,

    /*
    |--------------------------------------------------------------------------
    | Router
    |--------------------------------------------------------------------------
    |
    | API router config.
    |
    */

    'router' => [
        'prefix' => '/forum/api',
        'as' => 'forum.api.',
        'middleware' => ['auth:sanctum'],
        'auth_middleware' => ['auth:sanctum'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | Override to return your own resources for API responses.
    |
    */

    'resources' => [
        'category' => TeamTeaTime\Forum\Http\Resources\CategoryResource::class,
        'thread' => TeamTeaTime\Forum\Http\Resources\ThreadResource::class,
        'post' => TeamTeaTime\Forum\Http\Resources\PostResource::class,
    ],

];
