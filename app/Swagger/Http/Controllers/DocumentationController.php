<?php

namespace App\Swagger\Http\Controllers;

use App\Tenancy\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use L5Swagger\Http\Controllers\SwaggerController;

/**
 * Lets a person log in to a tenant from the documentation of the API, where the environment configures its OAuth client.
 *
 * L5-Swagger cannot do it: its page does not know the tenant nor the client, and does not send PKCE.
 */
class DocumentationController extends SwaggerController
{
    /**
     * Show the page of L5-Swagger or, with a client, one that logs in to the tenant of the query parameter `tenant`.
     */
    public function api(Request $request): Response
    {
        $clientId = config('passport.documentation.client_id');

        if (blank($clientId)) {
            return parent::api($request);
        }

        /** @var string $documentation */
        $documentation = $request->offsetGet('documentation');
        /** @var array{api: array{title: string}, ui: array{display: array<string, mixed>, authorization: array<string, mixed>}} $config */
        $config = $request->offsetGet('config');
        $tenant = $request->query('tenant');
        $tenant = is_string($tenant) && Tenant::isValidId($tenant) ? $tenant : null;

        return response()->view('swagger::documentation', [
            'documentation' => $documentation,
            'title'         => $config['api']['title'],
            'ui'            => $config['ui'],
            'contractUrl'   => $this->generateDocumentationFileURL($documentation, $config),
            'clientId'      => $clientId,
            'tenant'        => $tenant,
            'oauthUrls'     => $tenant === null ? null : [
                'authorizationUrl' => route('tenants.oauth.authorize', ['tenant' => $tenant]),
                'tokenUrl'         => route('tenants.oauth.token', ['tenant' => $tenant]),
                'refreshUrl'       => route('tenants.oauth.token', ['tenant' => $tenant]),
            ],
        ]);
    }

    /**
     * Return the page to which the login returns, with its script inside: Swagger UI has it in another file,
     * and L5-Swagger does not serve that file.
     */
    public function oauth2Callback(Request $request): string
    {
        /** @var string $documentation */
        $documentation = $request->offsetGet('documentation');
        $script = File::get(swagger_ui_dist_path($documentation) . '/oauth2-redirect.js');

        return str_replace('<script src="oauth2-redirect.js">', "<script>{$script}", parent::oauth2Callback($request));
    }
}
