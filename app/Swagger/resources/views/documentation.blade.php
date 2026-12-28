<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ l5_swagger_asset($documentation, 'swagger-ui.css') }}">
    <link rel="icon" type="image/png" href="{{ l5_swagger_asset($documentation, 'favicon-32x32.png') }}" sizes="32x32">
    <style>
        body { margin: 0; background: #fafafa; }
        .tenant { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; padding: 1rem 1.25rem; background: #1b1b1b; color: #fff; font: 1rem/1.5 system-ui, sans-serif; }
        .tenant input, .tenant button { padding: .5rem .75rem; border: 1px solid #8a8984; border-radius: .25rem; font: inherit; }
        .tenant button { cursor: pointer; }
        .tenant p { margin: 0; }
        @if ($tenant === null)
            /* Without a tenant there is no login page to go to. */
            .swagger-ui .auth-wrapper, .swagger-ui .authorization__btn { display: none; }
        @endif
    </style>
</head>
<body>
    <form class="tenant" method="GET">
        <label for="tenant">Tenant</label>
        <input id="tenant" name="tenant" value="{{ $tenant }}" placeholder="demo" autocapitalize="none" autocomplete="off" spellcheck="false" required>
        <button type="submit">Choose</button>
        <p>{{ $tenant === null ? 'Write the id of a tenant to log in to it and call its endpoints.' : 'Press Authorize to log in to this tenant.' }}</p>
    </form>

    <div id="swagger-ui"></div>

    <script src="{{ l5_swagger_asset($documentation, 'swagger-ui-bundle.js') }}"></script>
    <script>
        const tenant = @json($tenant);
        const oauthUrls = @json($oauthUrls);

        // The contract is one for every tenant: this puts the chosen one in its URLs of OAuth and in its examples.
        const useTenant = (contract) => {
            if (tenant !== null && contract?.components) {
                Object.assign(contract.components.securitySchemes.oauth2.flows.authorizationCode, oauthUrls);
                contract.components.parameters.Tenant.example = tenant;
            }

            return contract;
        };

        window.ui = SwaggerUIBundle({
            dom_id: '#swagger-ui',
            url: @json($contractUrl),
            oauth2RedirectUrl: @json(route("l5-swagger.{$documentation}.oauth2_callback")),
            validatorUrl: null,
            deepLinking: true,
            docExpansion: @json($ui['display']['doc_expansion']),
            filter: @json((bool) $ui['display']['filter']),
            persistAuthorization: @json((bool) $ui['authorization']['persist_authorization']),
            plugins: [() => ({
                statePlugins: { spec: { wrapActions: { updateJsonSpec: (update) => (contract) => update(useTenant(contract)) } } },
            })],
        });

        window.ui.initOAuth({ clientId: @json($clientId), usePkceWithAuthorizationCodeGrant: true });
    </script>
</body>
</html>
