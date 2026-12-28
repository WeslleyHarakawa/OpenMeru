# Contributing to OpenMeru Mail

Bug reports, translations and pull requests are welcome.

## Report a problem

Open an [issue](https://github.com/WeslleyHarakawa/OpenMeru/issues) with your version (shown in the admin panel), your PHP version and the steps to reproduce it. Do not paste passwords, tokens or e-mail contents.

## Send a change

1. Fork the repository and create a branch.
2. `composer install`
3. Make the change and add a test for it.
4. `php artisan test`
5. Open a pull request.

Every interface text exists in all ten files under `lang/`: a new one goes into each of them.
