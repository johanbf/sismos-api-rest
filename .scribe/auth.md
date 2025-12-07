# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer Bearer {YOUR_JWT_TOKEN}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

Para obtener un token JWT, utiliza el endpoint <code>POST /api/auth/login</code> con tus credenciales. El token debe incluirse en el header <code>Authorization: Bearer {token}</code> para acceder a los endpoints protegidos.
