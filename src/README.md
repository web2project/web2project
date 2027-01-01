# src/: namespaced core classes

New core classes live here, under the `Web2project\` namespace, one class per file. Composer's PSR-4 autoloader loads them (the `autoload` entry in `composer.json`), so they need no `require`:

| Class | File |
|---|---|
| `Web2project\Security\SecretStore` | `src/Security/SecretStore.php` |
| `Web2project\Security\SecretScope` | `src/Security/SecretScope.php` |
| `Web2project\Security\SecretProvider` | `src/Security/SecretProvider.php` |
| `Web2project\Security\DatabaseSecretProvider` | `src/Security/DatabaseSecretProvider.php` |
| `Web2project\Http\TrustedProxies` | `src/Http/TrustedProxies.php` |
| `Web2project\Help\HelpTopic` | `src/Help/HelpTopic.php` |
| `Web2project\Auth\Provider\Oidc` | `src/Auth/Provider/Oidc.php` |

### Secret storage

`Web2project\Security\SecretStore` encrypts secrets with libsodium secretbox.
Its database provider stores application-wide or user-scoped values in
`app_secrets`; callers can inject another `SecretProvider` later. Configure
`W2P_APP_KEY` as a base64-encoded 32-byte key, preferably through the process
environment. New installations generate one during setup. Keep a secure backup:
secrets cannot be decrypted without the key. Settings may use `env:NAME` to
resolve a value from the process environment. The LDAP bind password is moved
from its legacy config setting into the encrypted store on first LDAP use.

### Trusted proxies

`Web2project\Http\TrustedProxies` lets web2project run behind a reverse proxy
or load balancer that ends HTTPS. `base.php` loads it directly (the Composer
autoloader isn't loaded yet) and applies it to `$_SERVER` before
`W2P_BASE_URL` is set. Only when `REMOTE_ADDR` is in the `W2P_TRUSTED_PROXIES`
environment variable (IP addresses and CIDR ranges) are `X-Forwarded-Proto`,
`-Host`, `-Port` and `-For` honoured; the proxy's own address is kept in
`$_SERVER['W2P_PROXY_ADDR']`. The trusted-header sign-in (#458) is meant to use
the same list.

### Project conventions

- Don't add new `w2p_*` classes or new files under `classes/w2p/`. The existing ones keep their names, and `web2project_autoload()` keeps loading them, until 6.0 moves them here (#635). Old `w2p_*` names will keep working through 6.x.
- Inside a namespaced file, refer to global classes with a leading backslash: `\w2p_Core_BaseObject`, `\CProject`, `\Exception`.
- Module classes (`CProject`, `CTask`, `CFile`, …) stay in `modules/` with their current names; `w2p_old_autoload()` loads them. New module classes follow the module convention.
- Adding a class here needs no extra step. A git checkout made before this folder existed needs `composer dump-autoload` (or `composer install`) once; release packages already include it.

### BaseObject operation exceptions

`loadOrFail()`, `storeOrFail()` and `deleteOrFail()` throw `Web2project\Exceptions\NotFound`, `Forbidden`, `Validation` or `Conflict` for those failures. `Validation::getErrors()` returns the field errors. Other failures, including database errors, throw `RuntimeException`. The existing `load()`, `store()` and `delete()` methods keep their boolean behavior for current callers.

### Stateless user contexts

`w2p_Core_CAppUI::forUser($userId, $timezone)` loads a user's profile and preferences without authenticating or writing session/login state. The request authenticator must establish the user first, then set the returned context as `$GLOBALS['AppUI']` and initialize `$GLOBALS['acl']` before constructing model objects.

### ACL-filtered model lists

`w2p_Core_BaseObject::listAllowed($filters, $sort, $limit, $cursor)` runs one
query with the model's `setAllowedSQL()` restrictions applied in SQL. It
returns `items` and an opaque `nextCursor` (or `null` at the end). The base
class exposes only the `id` field; a model opts into other filter and sort
fields by overriding `getListAllowedFieldMap()` with public names mapped to
database columns. Filters use exact matches, and a `null` value matches SQL
`NULL`. Sort by a public field name in ascending order, or prefix it with `-`
for descending order; a missing sort defaults to ascending `id`. The projects
model currently allows `name`, `company`, `active` and `status`. Limits must
be from 1 through 200; API callers should apply their documented default of
50. A cursor can only be reused with the same filters and sort.
