# clementdarne.fr


## Build

Install the build dependencies once from the repository root.

```sh
composer install
npm ci
```

Run `./scripts/deploy.sh` after editing templates in `src/`, page content in `data/`, or styles in `src/assets/css/`. It generates `public/en/index.php` and `public/fr/index.php` and compiles the stylesheets into `public/assets/css/`.

Run `./scripts/start_server.sh` to preview the built site at `http://localhost:8000`.

## License

The content of this project itself is licensed under the [Creative Commons Attribution 4.0 International License](./public/LICENSE-CC-BY) except for Bootstrap icons which are licensed under the [MIT license](./public/assets/icons/bootstrap-icons/LICENSE.md). The underlying source code used to format and display that content is licensed under the [MIT license](./LICENSE).
