<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CTRU FHIR Facade · OpenAPI</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css">
    <style>body { margin: 0; } .swagger-ui .topbar { display: none; }</style>
</head>
<body>
<div id="swagger-ui"></div>
<script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
<script>
    SwaggerUIBundle({
        url: '{{ route('docs.spec', absolute: false) }}',
        dom_id: '#swagger-ui',
        tryItOutEnabled: true,
        defaultModelsExpandDepth: -1,
    });
</script>
</body>
</html>
