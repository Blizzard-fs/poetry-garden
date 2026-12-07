# Poetry Garden

Een Nederlandstalige Laravel-app voor het publiceren van bundels, hoofdstukken en gedichten. De fictieve bundel **Stadslicht** bevat tien voorbeeldgedichten. De lezer kan de tekstgrootte en leesmodus instellen. Het privébeheer ondersteunt concepten, previews, publicatie en afbeeldinguploads.

## Benodigdheden

PHP 8.2 of hoger met de Laravel-extensies, PDO SQLite voor de tests, PDO MySQL, GD en XMLWriter. Installeer ook Composer 2, Node.js 22 met npm, Python 3 en GNU Make. Op Windows kun je GNU Make vanuit PowerShell of Git Bash gebruiken. Zet PHP, Composer, npm, Python en make op je PATH.

## Testen vanuit een verse clone

```sh
make install
make test
```

| Opdracht | Controle |
| --- | --- |
| `make lint` | Composer-lockfile en PHP-opmaak met Pint |
| `make feature` | Laravel-featuretests voor toegang, concepten, publicatie, uploads, leesvolgorde en broninhoud |
| `make build` | TypeScript-controle en productiebuild met Vite |
| `make smoke` | Bouw assets, start een tijdelijke lokale server, laad de demo en controleer de publieke HTTP-routes |
| `make smoke-url SMOKE_URL=http://127.0.0.1:8765` | Leescontrole tegen een bestaande installatie met de oorspronkelijke demobundel |

`make test` voert lint, featuretests, build en HTTP-test uit, ook bij pushes en pull requests in GitHub Actions. De featuretests gebruiken SQLite in geheugen. De HTTP-test krijgt een eigen tijdelijk databasebestand en sluit de server na afloop. Als je systeem Python als python3 aanbiedt, gebruik dan `make test PYTHON=python3`.

## De demo openen

Voer na `make install` de volgende opdrachten uit. De eerste opdracht maakt alleen ontbrekende lokale bestanden aan.

```sh
php -r "if (!file_exists('.env')) copy('.env.example', '.env'); if (!file_exists('database/database.sqlite')) touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate
php artisan garden:seed
make build
make serve
```

Open [de demo](http://127.0.0.1:8765). Genereer de applicatiesleutel alleen bij de eerste installatie. Maak je eigen beheerder met `php artisan garden:admin` en log in op `/admin`. Er is geen standaardaccount. Bij productiehosting hoort de webroot op `public/` te wijzen. Gebruik daar HTTPS, secure cookies en een eigen productieconfiguratie.

## Licentie

De eigen applicatiecode en de fictieve voorbeeldinhoud vallen onder de [MIT-licentie](LICENSE). Externe afhankelijkheden behouden hun eigen licenties.
