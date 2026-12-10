Shared OpenAPI components, one per class (swagger-php keeps only one schema per class).

Every success response is `{ "message": string, "data": ... }`; every error is
`{ "message": string, "errors"?: { field: [string] } }`.
