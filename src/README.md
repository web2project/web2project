# src/: namespaced core classes

New core classes live here, under the `Web2project\` namespace, one class per file. Composer's PSR-4 autoloader loads them (the `autoload` entry in `composer.json`), so they need no `require`:

| Class | File |
|---|---|
| `Web2project\Security\SecretStore` | `src/Security/SecretStore.php` |
| `Web2project\Auth\Provider\Oidc` | `src/Auth/Provider/Oidc.php` |

- Don't add new `w2p_*` classes or new files under `classes/w2p/`. The existing ones keep their names, and `web2project_autoload()` keeps loading them, until 6.0 moves them here (#635). Old `w2p_*` names will keep working through 6.x.
- Inside a namespaced file, refer to global classes with a leading backslash: `\w2p_Core_BaseObject`, `\CProject`, `\Exception`.
- Module classes (`CProject`, `CTask`, `CFile`, …) stay in `modules/` with their current names; `w2p_old_autoload()` loads them. New module classes follow the module convention.
- Adding a class here needs no extra step. A git checkout made before this folder existed needs `composer dump-autoload` (or `composer install`) once; release packages already include it.

### BaseObject operation exceptions

`loadOrFail()`, `storeOrFail()` and `deleteOrFail()` throw `Web2project\Exceptions\NotFound`, `Forbidden`, `Validation` or `Conflict` for those failures. `Validation::getErrors()` returns the field errors. Other failures, including database errors, throw `RuntimeException`. The existing `load()`, `store()` and `delete()` methods keep their boolean behavior for current callers.

### Stateless user contexts

`w2p_Core_CAppUI::forUser($userId, $timezone)` loads a user's profile and preferences without authenticating or writing session/login state. The request authenticator must establish the user first, then set the returned context as `$GLOBALS['AppUI']` and initialize `$GLOBALS['acl']` before constructing model objects.
