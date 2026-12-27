<?php

namespace App\Http\Controllers;

use App\Support\Api\ApiResponseTrait;

abstract class ApiController extends Controller
{
    use ApiResponseTrait;
}
