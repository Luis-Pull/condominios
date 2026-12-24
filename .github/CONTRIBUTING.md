# Cómo contribuir

## 1. Prepara tu clon

Una vez por clon, antes de tu primer commit.

1. Instala Git 2.34 o posterior, la [GitHub CLI](https://cli.github.com) y [gitleaks](https://github.com/gitleaks/gitleaks#installing) 8.19 o posterior. En macOS:

   ```sh
   brew install git gh gitleaks
   ```

2. Inicia sesión en GitHub:

   ```sh
   gh auth login
   ```

3. Usa en Git un correo de tu cuenta de GitHub:

   ```sh
   git config --global user.email "<un correo de tu cuenta de GitHub>"
   ```

4. Si no tienes la llave SSH `~/.ssh/id_ed25519.pub`, créala:

   ```sh
   ssh-keygen -t ed25519
   ```

5. Prepara el clon:

   ```sh
   gh auth refresh --hostname github.com --scopes admin:ssh_signing_key
   bin/contributor-setup
   ```

Si el script se detiene, muestra el comando que falta: ejecútalo y ejecuta el script de nuevo. Terminó cuando dice `This clone is ready to contribute.`

Para firmar con otra llave: `bin/contributor-setup ~/.ssh/otra.pub`.

## 2. Flujo de trabajo diario

1. Crea una rama desde la rama principal:

   ```sh
   git fetch origin
   git switch -c <tu-rama> origin/main
   ```

2. Haz tus commits y sube la rama:

   ```sh
   git push -u origin <tu-rama>
   ```

   Si trabajas con un asistente de IA, pídele antes que revise tus cambios: las reglas de este repositorio para un asistente están en `AGENTS.md`.

3. Abre un pull request en GitHub. Si el trabajo no está listo, ábrelo como borrador.
   - Título: `tipo: descripción`, como `feat: agregar la página de inicio de sesión`. Los tipos están en [Título del pull request](#título-del-pull-request).
   - Descripción: completa las secciones What, Why y How it was tested.
4. Espera los checks `Protected files`, `Pull request title` y `Secret detection`, y el de la tecnología del repositorio: `Laravel`, `Vue`, `Go` o `Rust`. Si uno falla, sigue [Si algo falla](#si-algo-falla).
5. Espera la revisión con IA, que empieza cuando pasan todos los checks: es un comentario del pull request. Corrige los hallazgos de severidad crítica, alta o media y sube el commit: se revisa de nuevo. Los de severidad baja no bloquean.
6. Un admin revisa el pull request y lo mergea.

### Título del pull request

Formato: `tipo: descripción` o `tipo(scope): descripción`.

| Tipo | Para |
|---|---|
| `feat` | Una funcionalidad nueva |
| `fix` | La corrección de un defecto |
| `docs` | Solo documentación |
| `refactor` | Un cambio de código que no cambia el comportamiento |
| `perf` | Una mejora de rendimiento |
| `test` | Solo tests |
| `style` | El formato del código |
| `build`, `ci`, `chore` | La compilación, los workflows y el resto del mantenimiento |
| `revert` | Deshacer otro cambio |

- El scope es opcional. Solo lleva minúsculas sin acentos, dígitos, `.`, `-`, `_` y `/`: `fix(login): aceptar un correo con signo más`.
- Un `!` antes de los dos puntos marca un cambio incompatible: `feat!: quitar la API anterior`.

## Si algo falla

### El check `Pull request title`

Edita el título del pull request. El check corre de nuevo solo.

### El check de la tecnología

Abre el detalle del check para ver el paso que falló, ejecuta lo mismo en tu computadora, corrige y sube el commit.

| Check | En tu computadora |
|---|---|
| `Laravel` | `vendor/bin/pint` corrige el estilo; `vendor/bin/phpstan analyse`, si el repositorio lo usa; `npm run build`; `php artisan test` |
| `Vue` | `npm run lint` y `npm run format` corrigen el código; `npm run type-check`; `npm run test:unit`; `npm run build`. Si el lint reporta archivos de `.github/`, pide a un admin que el linter ignore esa carpeta |
| `Go` | `gofmt -w .` corrige el formato; `go vet ./...`; `go build ./...`; `go test ./...` |
| `Rust` | `cargo fmt --all` corrige el formato; `cargo clippy --all-targets -- -D warnings`; `cargo test` |

### Archivos protegidos

El check `Protected files` falla cuando tu pull request cambia uno de estos archivos, que solo cambia un admin:

- `.github/`
- `.githooks/`
- `.claude/`
- `AGENTS.md` y `CLAUDE.md`
- `.gitleaks.toml` y `.gitleaksignore`
- `bin/contributor-setup`

Saca esos archivos del pull request y pide el cambio a un admin.

Si una herramienta los cambia en tu computadora, como Laravel Boost cuando actualiza sus guías en `AGENTS.md` y `CLAUDE.md`, no subas ese cambio: `git restore AGENTS.md CLAUDE.md`.

### Si se encuentra un secreto

**En tu computadora**, el hook rechazó el commit: quita el secreto de tus cambios y haz el commit de nuevo.

**En el pull request**, falla el check `Secret detection`. Borrar el secreto en un commit posterior no basta:

1. Si el secreto es real, revócalo y genera uno nuevo: ya está expuesto.
2. Quítalo del commit que lo agregó: `git commit --amend` para el último commit, `git rebase -i origin/main` para uno anterior.
3. Sube la rama: `git push --force-with-lease`.

**Si es un falso positivo**, como un valor de ejemplo: agrega el comentario `gitleaks:allow` al final de esa línea, en el commit que la agrega. En un archivo sin comentarios, como JSON, pide a un admin que lo ignore y pásale la línea `Fingerprint` que muestra el hook o el check. Cuando lo mergee, usa el botón "Update branch" del pull request.

### Commits sin verificar

GitHub no mergea un pull request con un commit que no muestra "Verified".

1. Comprueba que `git config user.email` sea un correo de tu cuenta de GitHub.
2. Ejecuta `bin/contributor-setup`.
3. Firma de nuevo los commits de tu rama:

   ```sh
   git fetch origin
   git rebase --force-rebase origin/main
   git push --force-with-lease
   ```

### La revisión con IA

El pull request no se mergea mientras el estado `Pull request review` falle.

- Hallazgos de severidad crítica, alta o media: corrígelos y sube el commit.
- Si no estás de acuerdo con un hallazgo, explica por qué en un comentario que mencione a un admin: solo un admin acepta el resultado.
- Si el comentario dice que la revisión no se completó, o que la IA no revisa el pull request, avisa a un admin.
