# Security notes

This repository is a local demonstration. Demo passwords and the API token are public on purpose.

- Administrator pages require an enabled administrator account.
- Anonymous visitors are redirected to login, including direct unit, person, and download URLs.
- Generated files and uploads stay in the private files directory and are served only through access-checked controllers.
- The JSON API requires a bearer token and does not accept a browser session as authentication.
- Do not reuse the demo credentials on a public server.
