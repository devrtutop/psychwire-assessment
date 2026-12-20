# Assessment done by Rupert Tutop for Psychwire

Custom block theme for Dr Alex Rivera's one-page site.

## PHP structure

Theme PHP is object-oriented, namespaced under `Psychwire\Assessment`, and loaded with Composer PSR-4 autoload.

- `functions.php` loads `vendor/autoload.php` and boots `Theme`
- `src/` holds the theme classes
- `composer.json` maps `Psychwire\Assessment\` to `src/`

Regenerate the autoloader after adding a class:

```bash
composer dump-autoload
```
