.PHONY: phpstan php-cs-fixer fix serve install-git-hooks

phpstan:
	./vendor/bin/phpstan analyse --memory-limit=1G

php-cs-fixer:
	./vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes

fix:
	./vendor/bin/php-cs-fixer fix --allow-risky=yes

# Start FrankenPHP.
serve:
	frankenphp run

install-git-hooks:
	./bin/install-git-hooks.sh
