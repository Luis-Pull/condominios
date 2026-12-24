<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

/**
 * The attributes of OpenAPI describe the API for its documentation. PHP reads an attribute only
 * when the documentation is generated, so they need no package where it is not installed.
 */
#[OA\Info(version: '1.0.0', title: API_DOCUMENTATION_TITLE)]
abstract class Controller
{
    //
}
